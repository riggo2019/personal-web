<?php

namespace App\Services;

use App\Models\DailyLog;
use App\Models\User;
use App\Models\WeightLog;
use Carbon\Carbon;

class WeightProjectionService
{
    public const KCAL_PER_KG_BODY_WEIGHT = 7700.0;

    public function __construct(
        private readonly TdeeCalculationService $tdeeService
    ) {}

    /**
     * Tính toàn bộ đường cong cân nặng lý thuyết từ ngày sớm nhất đến hôm nay,
     * đồng thời ghép với cân nặng thực tế để vẽ biểu đồ so sánh.
     */
    public function getProjectionData(User $user, string $range = 'all'): array
    {
        $profile = $this->tdeeService->getOrCreateProfile($user);
        $todayStr = $this->tdeeService->todayVn();
        $today = Carbon::parse($todayStr, TdeeCalculationService::TIMEZONE);

        $weightLogs = WeightLog::where('user_id', $user->id)
            ->orderBy('log_date')
            ->get()
            ->keyBy(fn (WeightLog $w) => $w->log_date->toDateString());

        $dailyLogs = DailyLog::where('user_id', $user->id)
            ->withSum('mealEntries as total_intake', 'kcal')
            ->orderBy('log_date')
            ->get()
            ->keyBy(fn (DailyLog $d) => $d->log_date->toDateString());

        // Xác định ngày bắt đầu sớm nhất
        $candidates = array_filter([
            $profile->start_date?->toDateString(),
            $weightLogs->keys()->first(),
            $dailyLogs->keys()->first(),
            $todayStr,
        ]);

        sort($candidates);
        $startStr = $candidates[0];
        $start = Carbon::parse($startStr, TdeeCalculationService::TIMEZONE);

        if ($start->gt($today)) {
            $start = $today->copy();
        }

        $series = [];
        $currentTheory = (float) $profile->start_weight_kg;
        $cursor = $start->copy();
        $dayIndex = 0;

        while ($cursor->lte($today)) {
            $dateKey = $cursor->toDateString();
            $weightRecord = $weightLogs->get($dateKey);
            $dailyRecord = $dailyLogs->get($dateKey);

            $intake = $dailyRecord ? (float) ($dailyRecord->total_intake ?? 0) : 0.0;
            $tdee = $dailyRecord ? (float) $dailyRecord->tdee_snapshot : 0.0;

            $missingLog = true;
            $netKcal = null;

            if ($dayIndex === 0) {
                // Ngày đầu tiên: W_theory[0] = start_weight_kg
                $currentTheory = (float) $profile->start_weight_kg;
                $missingLog = $intake <= 0;
            } else {
                if ($intake > 0) {
                    if ($tdee <= 0) {
                        $refW = $this->tdeeService->getReferenceWeight($user, $dateKey, $profile);
                        $bmr = $this->tdeeService->calculateBmr($profile->gender, $refW, (float) $profile->height_cm, (int) $profile->age);
                        $tdee = round($bmr * TdeeCalculationService::BASE_ACTIVITY_FACTOR, 2);
                    }
                    $netKcal = round($intake - $tdee, 1);
                    $currentTheory = $currentTheory + ($netKcal / self::KCAL_PER_KG_BODY_WEIGHT);
                    $missingLog = false;
                } else {
                    // Ngày không có log ăn uống: giữ nguyên W_theory[t-1]
                    $missingLog = true;
                }
            }

            $series[] = [
                'date' => $dateKey,
                'label' => $cursor->format('d/m'),
                'actual_weight' => $weightRecord ? round((float) $weightRecord->weight_kg, 2) : null,
                'theoretical_weight' => round($currentTheory, 2),
                'missing_log' => $missingLog,
                'total_intake' => round($intake, 1),
                'tdee' => round($tdee, 1),
                'net_kcal' => $netKcal,
                'note' => $weightRecord?->note,
            ];

            $cursor->addDay();
            $dayIndex++;
        }

        // Lọc theo khoảng thời gian (nhưng giá trị lý thuyết đã tính tích lũy chuẩn từ ngày đầu)
        $filteredSeries = match ($range) {
            '7' => array_slice($series, -7),
            '14' => array_slice($series, -14),
            '30' => array_slice($series, -30),
            default => $series,
        };

        $latestWeightLog = $weightLogs->last();
        $currentActual = $latestWeightLog
            ? round((float) $latestWeightLog->weight_kg, 2)
            : round((float) $profile->start_weight_kg, 2);

        $latestPoint = end($series);
        $currentTheoretical = $latestPoint
            ? (float) $latestPoint['theoretical_weight']
            : round((float) $profile->start_weight_kg, 2);

        $variance = round($currentActual - $currentTheoretical, 2);
        $totalLost = round((float) $profile->start_weight_kg - $currentActual, 2);

        $varianceHint = $this->buildVarianceHint($variance);
        $goalPlan = $this->tdeeService->evaluateGoalRealism(
            $profile->gender,
            (int) $profile->age,
            (float) $profile->height_cm,
            $currentActual,
            (float) $profile->target_weight_kg,
            (float) ($profile->weekly_goal_kg ?? 0.5),
            $todayStr
        );

        return [
            'range' => $range,
            'target_weight_kg' => round((float) $profile->target_weight_kg, 2),
            'start_weight_kg' => round((float) $profile->start_weight_kg, 2),
            'series' => array_values($filteredSeries),
            'full_series_map' => collect($series)->pluck('theoretical_weight', 'date')->all(),
            'goal_plan' => $goalPlan,
            'summary' => [
                'current_actual_weight' => $currentActual,
                'latest_weight_date' => $latestWeightLog?->log_date?->toDateString(),
                'current_theoretical_weight' => $currentTheoretical,
                'variance' => $variance,
                'variance_hint' => $varianceHint,
                'total_lost_kg' => $totalLost,
                'target_weight_kg' => round((float) $profile->target_weight_kg, 2),
                'remaining_to_target' => round($currentActual - (float) $profile->target_weight_kg, 2),
            ],
        ];
    }

    private function buildVarianceHint(float $variance): string
    {
        if (abs($variance) <= 0.35) {
            return 'Rất sát với tính toán calo! TDEE ước tính hiện tại khá chính xác.';
        }

        if ($variance > 0.35) {
            return 'Thực tế cao hơn lý thuyết — có thể do giữ nước tạm thời (ăn mặn/tập nặng) hoặc TDEE thực tế thấp hơn ước tính.';
        }

        return 'Thực tế giảm nhanh hơn lý thuyết — có thể do mất nước/glycogen hoặc mức vận động thực tế cao hơn ước tính.';
    }
}

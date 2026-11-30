<?php

namespace App\Services;

use App\Models\DailyLog;
use App\Models\FitnessProfile;
use App\Models\MealEntry;
use App\Models\User;
use App\Models\WeightLog;
use Carbon\Carbon;

class TdeeCalculationService
{
    public const TIMEZONE = 'Asia/Ho_Chi_Minh';
    public const BASE_ACTIVITY_FACTOR = 1.2;
    public const WALKING_BASELINE_STEPS = 2000;
    public const WALKING_KCAL_PER_STEP_PER_KG = 0.00055;

    /**
     * Danh sách bài tập phổ biến kèm hệ số MET chuẩn.
     */
    public const WORKOUT_PRESETS = [
        ['key' => 'gym', 'name' => 'Gym / Tập kháng lực', 'met' => 5.5],
        ['key' => 'brisk_walk', 'name' => 'Đi bộ nhanh', 'met' => 4.3],
        ['key' => 'jogging', 'name' => 'Chạy bộ nhẹ', 'met' => 8.0],
        ['key' => 'running', 'name' => 'Chạy bộ tốc độ cao', 'met' => 10.5],
        ['key' => 'cycling', 'name' => 'Đạp xe', 'met' => 7.5],
        ['key' => 'swimming', 'name' => 'Bơi lội', 'met' => 8.0],
        ['key' => 'hiit', 'name' => 'HIIT / Cardio cường độ cao', 'met' => 9.0],
        ['key' => 'badminton', 'name' => 'Cầu lông', 'met' => 5.5],
        ['key' => 'football', 'name' => 'Bóng đá / Bóng rổ', 'met' => 7.0],
        ['key' => 'yoga', 'name' => 'Yoga / Giãn cơ', 'met' => 3.0],
    ];

    public function todayVn(): string
    {
        return Carbon::now(self::TIMEZONE)->toDateString();
    }

    public function getOrCreateProfile(User $user): FitnessProfile
    {
        $today = $this->todayVn();

        return FitnessProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'gender' => 'male',
                'age' => 26,
                'height_cm' => 170.0,
                'start_weight_kg' => 72.0,
                'target_weight_kg' => 65.0,
                'start_date' => $today,
                'target_date' => Carbon::parse($today, self::TIMEZONE)->addDays(98)->toDateString(),
                'weekly_goal_kg' => 0.50,
                'daily_deficit_goal' => 550,
            ]
        );
    }

    /**
     * Đánh giá tính thực tế của mục tiêu giảm/tăng cân theo thể trạng (BMR, TDEE nền, % cân nặng, BMI)
     * và tự động tính số ngày / ngày dự kiến đạt mục tiêu.
     */
    public function evaluateGoalRealism(
        string $gender,
        int $age,
        float $heightCm,
        float $currentWeightKg,
        float $targetWeightKg,
        float $weeklyGoalKg,
        ?string $baseDate = null
    ): array {
        $baseDate = $baseDate ?: $this->todayVn();
        $heightM = max(1.0, $heightCm / 100.0);
        $bmiCurrent = round($currentWeightKg / ($heightM * $heightM), 1);
        $bmiTarget = round($targetWeightKg / ($heightM * $heightM), 1);
        $minHealthyWeightKg = round(18.5 * $heightM * $heightM, 1);

        $bmr = $this->calculateBmr($gender, $currentWeightKg, $heightCm, $age);
        $sedentaryTdee = round($bmr * self::BASE_ACTIVITY_FACTOR, 1);
        $safeFloor = $gender === 'female' ? 1200 : 1500;

        $diffKg = round($currentWeightKg - $targetWeightKg, 2); // > 0: giảm cân, < 0: tăng cân
        $absDiffKg = abs($diffKg);

        if ($absDiffKg < 0.05) {
            $goalType = 'maintain';
        } elseif ($diffKg > 0) {
            $goalType = 'lose';
        } else {
            $goalType = 'gain';
        }

        // Làm tròn xuống bội số 0.05 kg cho các ngưỡng trần để thực tế & dễ chọn
        $roundStep = fn (float $v) => max(0.10, floor($v * 20) / 20);

        if ($goalType === 'lose') {
            // Khuyến nghị tối ưu theo khoa học: <= 1% trọng lượng cơ thể/tuần và không đẩy mức ăn dưới sàn an toàn quá sâu
            $byBodyPercentOptimal = min(1.00, $currentWeightKg * 0.01);
            $byCalorieFloorOptimal = max(0.25, ($sedentaryTdee - $safeFloor) / 1100.0);
            $recommendedMaxWeekly = $roundStep(min($byBodyPercentOptimal, $byCalorieFloorOptimal));

            // Ngưỡng trần cứng thực tế: <= 1.25% cân nặng/tuần, tối đa 1.25 kg/tuần, và không vượt quá (sedentaryTdee - safeFloor + 300) / 1100
            $byBodyPercentHard = min(1.25, $currentWeightKg * 0.0125);
            $byCalorieHard = max(0.30, (($sedentaryTdee - $safeFloor) + 300) / 1100.0);
            $hardMaxWeekly = $roundStep(min(1.25, $byBodyPercentHard, $byCalorieHard));
            if ($hardMaxWeekly < $recommendedMaxWeekly) {
                $recommendedMaxWeekly = $hardMaxWeekly;
            }
            $minWeekly = 0.10;
        } elseif ($goalType === 'gain') {
            // Tăng cân lành mạnh: tối ưu <= 0.35 kg/tuần, trần cứng 0.50 kg/tuần để hạn chế tích mỡ
            $recommendedMaxWeekly = 0.35;
            $hardMaxWeekly = 0.50;
            $minWeekly = 0.10;
        } else {
            $recommendedMaxWeekly = 0.00;
            $hardMaxWeekly = 0.00;
            $minWeekly = 0.00;
        }

        $effectiveWeekly = $goalType === 'maintain' ? 0.0 : max(0.0, round($weeklyGoalKg, 2));
        $dailyDeltaKcal = (int) round($effectiveWeekly * 1100); // 7700 / 7 = 1100 kcal/ngày cho mỗi 1kg/tuần
        $dailyDeficitGoal = match ($goalType) {
            'lose' => $dailyDeltaKcal,
            'gain' => -$dailyDeltaKcal,
            default => 0,
        };

        $projectedDailyIntake = round($sedentaryTdee - $dailyDeficitGoal, 0);

        $estimatedDays = 0;
        $estimatedWeeks = 0.0;
        $estimatedTargetDate = $baseDate;

        if ($goalType !== 'maintain' && $effectiveWeekly > 0) {
            $estimatedWeeks = round($absDiffKg / $effectiveWeekly, 1);
            $estimatedDays = (int) ceil(($absDiffKg / $effectiveWeekly) * 7);
            $estimatedTargetDate = Carbon::parse($baseDate, self::TIMEZONE)
                ->addDays($estimatedDays)
                ->toDateString();
        }

        $warnings = [];
        $status = 'optimal';

        // Kiểm tra BMI mục tiêu
        if ($bmiTarget < 16.0) {
            $status = 'unrealistic';
            $warnings[] = "Cân nặng mục tiêu ({$targetWeightKg} kg) tương ứng BMI {$bmiTarget} — mức suy dinh dưỡng nguy hiểm. Cân nặng lành mạnh tối thiểu cho chiều cao {$heightCm} cm là {$minHealthyWeightKg} kg (BMI 18.5).";
        } elseif ($bmiTarget < 18.5 && $goalType === 'lose') {
            $status = $status === 'unrealistic' ? 'unrealistic' : 'caution';
            $warnings[] = "Cân nặng mục tiêu ({$targetWeightKg} kg) có BMI {$bmiTarget} (< 18.5 - thiếu cân). Khuyến nghị đặt mục tiêu từ {$minHealthyWeightKg} kg trở lên.";
        }

        // Kiểm tra tốc độ theo tuần so với thể trạng
        if ($goalType !== 'maintain') {
            if ($effectiveWeekly <= 0) {
                $status = 'unrealistic';
                $warnings[] = 'Vui lòng chọn tốc độ thay đổi cân nặng lớn hơn 0 kg/tuần.';
            } elseif ($effectiveWeekly > $hardMaxWeekly + 0.001) {
                $status = 'unrealistic';
                $actionLabel = $goalType === 'lose' ? 'giảm' : 'tăng';
                $warnings[] = "Mức {$actionLabel} {$effectiveWeekly} kg/tuần vượt quá giới hạn an toàn cho thể trạng hiện tại (tối đa cho phép: {$hardMaxWeekly} kg/tuần). Tốc độ quá nhanh dễ gây mất cơ, mệt mỏi hoặc tích mỡ thừa.";
            } elseif ($effectiveWeekly > $recommendedMaxWeekly + 0.001) {
                if ($status !== 'unrealistic') {
                    $status = 'caution';
                }
                if ($goalType === 'lose') {
                    $warnings[] = "Tốc độ {$effectiveWeekly} kg/tuần (thâm hụt ~{$dailyDeficitGoal} kcal/ngày) khá cao so với thể trạng hiện tại (mức tối ưu: ≤ {$recommendedMaxWeekly} kg/tuần). Bạn nên kết hợp thêm vận động để không ăn dưới sàn {$safeFloor} kcal/ngày.";
                } else {
                    $warnings[] = "Tốc độ tăng {$effectiveWeekly} kg/tuần khá nhanh (mức tối ưu tăng cơ ít mỡ: ≤ {$recommendedMaxWeekly} kg/tuần).";
                }
            }

            if ($goalType === 'lose' && $projectedDailyIntake < $safeFloor && $status !== 'unrealistic') {
                $status = 'caution';
                $warnings[] = "Nếu không tập luyện thêm, mức ăn dự kiến ({$projectedDailyIntake} kcal) thấp hơn sàn an toàn ({$safeFloor} kcal/ngày). Hãy đi bộ/tập luyện thêm hoặc giảm tốc độ xuống ≤ {$recommendedMaxWeekly} kg/tuần.";
            }
        }

        return [
            'goal_type' => $goalType,
            'current_weight_kg' => round($currentWeightKg, 2),
            'target_weight_kg' => round($targetWeightKg, 2),
            'weight_to_go_kg' => round($absDiffKg, 2),
            'weekly_goal_kg' => $effectiveWeekly,
            'min_weekly_kg' => $minWeekly,
            'recommended_max_weekly_kg' => $recommendedMaxWeekly,
            'hard_max_weekly_kg' => $hardMaxWeekly,
            'daily_deficit_goal' => $dailyDeficitGoal,
            'sedentary_tdee' => $sedentaryTdee,
            'projected_daily_intake' => $projectedDailyIntake,
            'safe_floor_kcal' => $safeFloor,
            'bmi_current' => $bmiCurrent,
            'bmi_target' => $bmiTarget,
            'min_healthy_weight_kg' => $minHealthyWeightKg,
            'estimated_days' => $estimatedDays,
            'estimated_weeks' => $estimatedWeeks,
            'estimated_target_date' => $estimatedTargetDate,
            'status' => $status,
            'warnings' => $warnings,
        ];
    }

    /**
     * Lấy cân nặng tham chiếu cho ngày D: bản ghi weight_logs mới nhất có log_date <= D,
     * nếu chưa có thì dùng start_weight_kg trong hồ sơ.
     */
    public function getReferenceWeight(User $user, string $date, ?FitnessProfile $profile = null): float
    {
        $profile = $profile ?? $this->getOrCreateProfile($user);

        $latest = WeightLog::where('user_id', $user->id)
            ->whereDate('log_date', '<=', $date)
            ->orderByDesc('log_date')
            ->first();

        return $latest ? (float) $latest->weight_kg : (float) $profile->start_weight_kg;
    }

    /**
     * Công thức Mifflin-St Jeor tính BMR.
     */
    public function calculateBmr(string $gender, float $weightKg, float $heightCm, int $age): float
    {
        $base = (10 * $weightKg) + (6.25 * $heightCm) - (5 * $age);

        return round($gender === 'female' ? $base - 161 : $base + 5, 2);
    }

    /**
     * Calo đi bộ: chỉ tính phần bước vượt mức nền 2.000 bước.
     */
    public function calculateWalkingKcal(int $steps, float $weightKg): float
    {
        $extraSteps = max(0, $steps - self::WALKING_BASELINE_STEPS);

        return round($extraSteps * self::WALKING_KCAL_PER_STEP_PER_KG * $weightKg, 2);
    }

    /**
     * Calo bài tập theo hệ số MET.
     */
    public function calculateWorkoutKcal(float $met, float $weightKg, int $durationMin): float
    {
        return round($met * $weightKg * ($durationMin / 60), 2);
    }

    public function getOrCreateDailyLog(User $user, string $date): DailyLog
    {
        $log = DailyLog::firstOrCreate(
            [
                'user_id' => $user->id,
                'log_date' => $date,
            ],
            [
                'steps' => 0,
                'bmr_snapshot' => 0,
                'tdee_snapshot' => 0,
            ]
        );

        if ((float) $log->bmr_snapshot <= 0 || (float) $log->tdee_snapshot <= 0) {
            $log = $this->recalculateDailyLog($log);
        }

        return $log;
    }

    /**
     * Tính lại BMR & TDEE động cho một DailyLog cụ thể và lưu snapshot.
     */
    public function recalculateDailyLog(DailyLog $log, ?FitnessProfile $profile = null): DailyLog
    {
        $user = $log->user ?? User::findOrFail($log->user_id);
        $profile = $profile ?? $this->getOrCreateProfile($user);
        $dateStr = $log->log_date instanceof Carbon
            ? $log->log_date->toDateString()
            : (string) $log->log_date;

        $weightKg = $this->getReferenceWeight($user, $dateStr, $profile);
        $bmr = $this->calculateBmr($profile->gender, $weightKg, (float) $profile->height_cm, (int) $profile->age);
        $walkingKcal = $this->calculateWalkingKcal((int) $log->steps, $weightKg);
        $workoutsKcal = $log->relationLoaded('workouts')
            ? (float) $log->workouts->sum('kcal_burned')
            : (float) $log->workouts()->sum('kcal_burned');

        $tdee = round(($bmr * self::BASE_ACTIVITY_FACTOR) + $walkingKcal + $workoutsKcal, 2);

        if (abs((float) $log->bmr_snapshot - $bmr) > 0.009 || abs((float) $log->tdee_snapshot - $tdee) > 0.009) {
            $log->bmr_snapshot = $bmr;
            $log->tdee_snapshot = $tdee;
            $log->save();
        }

        return $log;
    }

    /**
     * Tính lại tất cả daily_logs từ ngày $fromDate trở về sau (khi cập nhật cân nặng hoặc hồ sơ).
     */
    public function recalculateFromDate(User $user, ?string $fromDate = null): void
    {
        $profile = $this->getOrCreateProfile($user);
        $query = DailyLog::where('user_id', $user->id);

        if ($fromDate) {
            $query->whereDate('log_date', '>=', $fromDate);
        }

        $logs = $query->get();
        foreach ($logs as $log) {
            $this->recalculateDailyLog($log, $profile);
        }
    }

    /**
     * Xây dựng payload tổng quan đầy đủ cho 1 ngày (dùng cho Dashboard & Lịch sử).
     */
    public function buildDaySummary(User $user, string $date, bool $createIfMissing = true): array
    {
        $profile = $this->getOrCreateProfile($user);
        $today = $this->todayVn();

        if ($createIfMissing) {
            $log = $this->getOrCreateDailyLog($user, $date);
        } else {
            $log = DailyLog::where('user_id', $user->id)
                ->whereDate('log_date', $date)
                ->first();
        }

        $weightKg = $this->getReferenceWeight($user, $date, $profile);

        if ($log) {
            $log->load(['workouts', 'mealEntries']);
            $log = $this->recalculateDailyLog($log, $profile);
            $steps = (int) $log->steps;
            $bmr = (float) $log->bmr_snapshot;
            $tdee = (float) $log->tdee_snapshot;
            $workouts = $log->workouts;
            $meals = $log->mealEntries;
        } else {
            $steps = 0;
            $bmr = $this->calculateBmr($profile->gender, $weightKg, (float) $profile->height_cm, (int) $profile->age);
            $tdee = round($bmr * self::BASE_ACTIVITY_FACTOR, 2);
            $workouts = collect();
            $meals = collect();
        }

        $walkingKcal = $this->calculateWalkingKcal($steps, $weightKg);
        $workoutsKcal = round((float) $workouts->sum('kcal_burned'), 2);
        $sedentaryKcal = round($bmr * self::BASE_ACTIVITY_FACTOR, 2);

        $totalIntake = round((float) $meals->sum('kcal'), 1);
        $totalProtein = round((float) $meals->sum('protein'), 1);
        $totalCarb = round((float) $meals->sum('carb'), 1);
        $totalFat = round((float) $meals->sum('fat'), 1);

        $deficitGoal = (int) $profile->daily_deficit_goal;
        $targetIntake = round(max(0, $tdee - $deficitGoal), 1);
        $remainingKcal = round($targetIntake - $totalIntake, 1);

        // Thâm hụt thực tế (> 0 nghĩa là đang thâm hụt, < 0 nghĩa là thặng dư)
        $actualDeficit = round($tdee - $totalIntake, 1);

        $safeFloor = $profile->gender === 'female' ? 1200 : 1500;
        $isLowTargetWarning = $targetIntake < $safeFloor;
        $isLowIntakeWarning = $totalIntake > 0 && $totalIntake < $safeFloor;

        // Mục tiêu macro tham chiếu hợp lý (Protein 30%, Carb 45%, Fat 25% trên targetIntake)
        $macroTargetKcal = max($safeFloor, $targetIntake);
        $macroTargets = [
            'protein_g' => round(($macroTargetKcal * 0.30) / 4),
            'carb_g' => round(($macroTargetKcal * 0.45) / 4),
            'fat_g' => round(($macroTargetKcal * 0.25) / 9),
        ];

        $mealsByType = [];
        foreach (MealEntry::MEAL_TYPES as $key => $label) {
            $group = $meals->where('meal_type', $key)->values();
            $mealsByType[$key] = [
                'key' => $key,
                'label' => $label,
                'total_kcal' => round((float) $group->sum('kcal'), 1),
                'items' => $group->map(fn (MealEntry $m) => [
                    'id' => $m->id,
                    'meal_type' => $m->meal_type,
                    'food_id' => $m->food_id,
                    'food_name' => $m->food_name,
                    'grams' => $m->grams,
                    'kcal' => round((float) $m->kcal, 1),
                    'protein' => round((float) $m->protein, 1),
                    'carb' => round((float) $m->carb, 1),
                    'fat' => round((float) $m->fat, 1),
                    'is_one_time' => (bool) $m->is_one_time,
                ])->all(),
            ];
        }

        // Trạng thái ngày (dùng cho màu lịch)
        $status = 'empty';
        if ($totalIntake > 0) {
            if ($totalIntake <= $targetIntake + 50) {
                $status = 'green'; // Đạt mục tiêu thâm hụt
            } elseif ($totalIntake <= $tdee) {
                $status = 'yellow'; // Sát TDEE (vẫn thâm hụt nhẹ)
            } else {
                $status = 'red'; // Vượt TDEE
            }
        }

        $goalPlan = $this->evaluateGoalRealism(
            $profile->gender,
            (int) $profile->age,
            (float) $profile->height_cm,
            $weightKg,
            (float) $profile->target_weight_kg,
            (float) ($profile->weekly_goal_kg ?? round(abs((int) $profile->daily_deficit_goal) / 1100, 2)),
            $today
        );

        return [
            'date' => $date,
            'today_vn' => $today,
            'is_today' => $date === $today,
            'log_id' => $log?->id,
            'reference_weight_kg' => $weightKg,
            'steps' => $steps,
            'sedentary_kcal' => $sedentaryKcal,
            'walking_kcal' => $walkingKcal,
            'workouts_kcal' => $workoutsKcal,
            'bmr' => round($bmr, 1),
            'tdee' => round($tdee, 1),
            'deficit_goal' => $deficitGoal,
            'target_intake' => $targetIntake,
            'total_intake' => $totalIntake,
            'remaining_kcal' => $remainingKcal,
            'actual_deficit' => $actualDeficit,
            'safe_floor_kcal' => $safeFloor,
            'is_low_target_warning' => $isLowTargetWarning,
            'is_low_intake_warning' => $isLowIntakeWarning,
            'status' => $status,
            'macros' => [
                'protein' => $totalProtein,
                'carb' => $totalCarb,
                'fat' => $totalFat,
                'targets' => $macroTargets,
            ],
            'workouts' => $workouts->map(fn ($w) => [
                'id' => $w->id,
                'name' => $w->name,
                'met_value' => $w->met_value,
                'duration_min' => $w->duration_min,
                'kcal_burned' => round((float) $w->kcal_burned, 1),
            ])->values()->all(),
            'meals_by_type' => $mealsByType,
            'goal_plan' => $goalPlan,
            'profile' => [
                'gender' => $profile->gender,
                'age' => $profile->age,
                'height_cm' => $profile->height_cm,
                'start_weight_kg' => $profile->start_weight_kg,
                'target_weight_kg' => $profile->target_weight_kg,
                'start_date' => $profile->start_date?->toDateString(),
                'target_date' => $profile->target_date?->toDateString(),
                'weekly_goal_kg' => (float) ($profile->weekly_goal_kg ?? 0.5),
                'daily_deficit_goal' => $profile->daily_deficit_goal,
            ],
        ];
    }
}

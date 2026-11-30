<?php

namespace App\Http\Controllers\Fitness;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fitness\StoreWorkoutRequest;
use App\Http\Requests\Fitness\UpdateStepsRequest;
use App\Models\DailyLog;
use App\Models\DailyWorkout;
use App\Models\Food;
use App\Models\MealEntry;
use App\Services\TdeeCalculationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FitnessDashboardController extends Controller
{
    private static bool $systemFoodsVerified = false;

    public function __construct(
        private readonly TdeeCalculationService $tdeeService
    ) {}

    public function index(Request $request): View
    {
        // Tự động seed 68 thực phẩm chuẩn VN nếu database mới tinh (chỉ kiểm tra 1 lần mỗi worker)
        if (!self::$systemFoodsVerified) {
            if (!Food::whereNull('user_id')->exists()) {
                (new \Database\Seeders\VietnameseFoodSeeder())->run();
            }
            self::$systemFoodsVerified = true;
        }

        $user = $request->user();
        $today = $this->tdeeService->todayVn();
        $daySummary = $this->tdeeService->buildDaySummary($user, $today, true);

        return view('fitness.index', [
            'todayVn' => $today,
            'initialDay' => $daySummary,
            'workoutPresets' => TdeeCalculationService::WORKOUT_PRESETS,
            'foodCategories' => Food::CATEGORIES,
            'mealTypes' => MealEntry::MEAL_TYPES,
        ]);
    }

    public function showDay(Request $request): JsonResponse
    {
        $user = $request->user();
        $date = $request->query('date', $this->tdeeService->todayVn());

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $date)) {
            $date = $this->tdeeService->todayVn();
        }

        $isToday = $date === $this->tdeeService->todayVn();
        $summary = $this->tdeeService->buildDaySummary($user, $date, $isToday);

        return response()->json([
            'success' => true,
            'day' => $summary,
        ]);
    }

    public function calendarMonth(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = $this->tdeeService->getOrCreateProfile($user);
        $todayStr = $this->tdeeService->todayVn();
        $monthParam = $request->query('month', substr($todayStr, 0, 7));

        if (!preg_match('/^\d{4}-\d{2}$/', (string) $monthParam)) {
            $monthParam = substr($todayStr, 0, 7);
        }

        $startOfMonth = Carbon::createFromFormat('Y-m-d', $monthParam . '-01', TdeeCalculationService::TIMEZONE);
        $endOfMonth = $startOfMonth->copy()->endOfMonth();

        $logs = DailyLog::where('user_id', $user->id)
            ->whereBetween('log_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->withSum('mealEntries as total_intake', 'kcal')
            ->get()
            ->keyBy(fn (DailyLog $d) => $d->log_date->toDateString());

        $deficitGoal = (int) $profile->daily_deficit_goal;
        $days = [];
        $cursor = $startOfMonth->copy();

        while ($cursor->lte($endOfMonth)) {
            $key = $cursor->toDateString();
            $log = $logs->get($key);
            $intake = $log ? round((float) ($log->total_intake ?? 0), 1) : 0.0;
            $tdee = $log ? round((float) $log->tdee_snapshot, 1) : 0.0;
            $target = max(0, $tdee - $deficitGoal);

            $status = 'empty';
            if ($intake > 0 && $tdee > 0) {
                if ($intake <= $target + 50) {
                    $status = 'green';
                } elseif ($intake <= $tdee) {
                    $status = 'yellow';
                } else {
                    $status = 'red';
                }
            } elseif ($intake > 0) {
                $status = 'yellow';
            }

            $days[$key] = [
                'date' => $key,
                'status' => $status,
                'total_intake' => $intake,
                'tdee' => $tdee,
                'target_intake' => round($target, 1),
            ];

            $cursor->addDay();
        }

        return response()->json([
            'success' => true,
            'month' => $monthParam,
            'today_vn' => $todayStr,
            'days' => $days,
        ]);
    }

    public function updateSteps(UpdateStepsRequest $request): JsonResponse
    {
        $user = $request->user();
        $date = $request->validated('log_date') ?: $this->tdeeService->todayVn();

        $log = $this->tdeeService->getOrCreateDailyLog($user, $date);
        $log->steps = (int) $request->validated('steps');
        $log->save();

        $this->tdeeService->recalculateDailyLog($log);

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật số bước đi bộ và tính lại TDEE.',
            'day' => $this->tdeeService->buildDaySummary($user, $date, true),
        ]);
    }

    public function storeWorkout(StoreWorkoutRequest $request): JsonResponse
    {
        $user = $request->user();
        $validated = $request->validated();
        $date = $validated['log_date'] ?? $this->tdeeService->todayVn();

        $log = $this->tdeeService->getOrCreateDailyLog($user, $date);
        $weightKg = $this->tdeeService->getReferenceWeight($user, $date);

        $met = isset($validated['met_value']) && $validated['met_value'] !== null
            ? (float) $validated['met_value']
            : null;
        $durationMin = (int) $validated['duration_min'];

        if (isset($validated['kcal_burned']) && $validated['kcal_burned'] !== null && $validated['kcal_burned'] > 0) {
            $kcalBurned = round((float) $validated['kcal_burned'], 2);
        } else {
            $kcalBurned = $this->tdeeService->calculateWorkoutKcal($met ?? 5.0, $weightKg, $durationMin);
        }

        $workout = DailyWorkout::create([
            'daily_log_id' => $log->id,
            'name' => trim($validated['name']),
            'met_value' => $met,
            'duration_min' => $durationMin,
            'kcal_burned' => $kcalBurned,
        ]);

        $this->tdeeService->recalculateDailyLog($log);

        return response()->json([
            'success' => true,
            'message' => 'Đã thêm bài tập và cập nhật TDEE ngày ' . $date . '.',
            'workout' => $workout,
            'day' => $this->tdeeService->buildDaySummary($user, $date, true),
        ], 201);
    }

    public function destroyWorkout(Request $request, DailyWorkout $workout): JsonResponse
    {
        $user = $request->user();
        $log = $workout->dailyLog;

        if (!$log || (int) $log->user_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền xóa bài tập này.',
            ], 403);
        }

        $date = $log->log_date->toDateString();
        $workout->delete();
        $this->tdeeService->recalculateDailyLog($log);

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa bài tập.',
            'day' => $this->tdeeService->buildDaySummary($user, $date, true),
        ]);
    }
}

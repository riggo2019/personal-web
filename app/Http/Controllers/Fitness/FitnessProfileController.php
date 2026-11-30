<?php

namespace App\Http\Controllers\Fitness;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fitness\UpdateProfileRequest;
use App\Services\DemoDataService;
use App\Services\TdeeCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FitnessProfileController extends Controller
{
    public function __construct(
        private readonly TdeeCalculationService $tdeeService,
        private readonly DemoDataService $demoDataService
    ) {}

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $profile = $this->tdeeService->getOrCreateProfile($user);
        $validated = $request->validated();
        $today = $this->tdeeService->todayVn();

        $latestWeight = $user->weightLogs()->orderByDesc('log_date')->value('weight_kg');
        $refWeight = $latestWeight !== null ? (float) $latestWeight : (float) $validated['start_weight_kg'];

        $plan = $this->tdeeService->evaluateGoalRealism(
            $validated['gender'],
            (int) $validated['age'],
            (float) $validated['height_cm'],
            $refWeight,
            (float) $validated['target_weight_kg'],
            (float) $validated['weekly_goal_kg'],
            $today
        );

        $profile->update([
            'gender' => $validated['gender'],
            'age' => (int) $validated['age'],
            'height_cm' => (float) $validated['height_cm'],
            'start_weight_kg' => (float) $validated['start_weight_kg'],
            'target_weight_kg' => (float) $validated['target_weight_kg'],
            'start_date' => $validated['start_date'],
            'weekly_goal_kg' => $plan['weekly_goal_kg'],
            'daily_deficit_goal' => $plan['daily_deficit_goal'],
            'target_date' => $plan['estimated_target_date'],
        ]);

        // Tính lại BMR/TDEE cho tất cả các ngày đã ghi nhận
        $this->tdeeService->recalculateFromDate($user, null);

        return response()->json([
            'success' => true,
            'message' => $plan['goal_type'] === 'maintain'
                ? 'Đã lưu hồ sơ ở chế độ giữ cân.'
                : "Đã lưu hồ sơ! Dự kiến đạt mục tiêu sau ~{$plan['estimated_days']} ngày ({$plan['estimated_target_date']}).",
            'goal_plan' => $plan,
            'day' => $this->tdeeService->buildDaySummary($user, $today, true),
        ]);
    }

    public function seedDemo(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->demoDataService->seedFourteenDays($user);

        $today = $this->tdeeService->todayVn();

        return response()->json([
            'success' => true,
            'message' => 'Đã tạo 14 ngày dữ liệu mẫu (ăn uống, vận động và cân nặng) cho tài khoản của bạn.',
            'day' => $this->tdeeService->buildDaySummary($user, $today, true),
        ]);
    }

    public function clearData(Request $request): JsonResponse
    {
        $user = $request->user();
        $this->demoDataService->clearUserData($user);

        $today = $this->tdeeService->todayVn();

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa sạch dữ liệu theo dõi của bạn.',
            'day' => $this->tdeeService->buildDaySummary($user, $today, true),
        ]);
    }
}

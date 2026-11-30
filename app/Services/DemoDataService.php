<?php

namespace App\Services;

use App\Models\DailyLog;
use App\Models\DailyWorkout;
use App\Models\Food;
use App\Models\MealEntry;
use App\Models\User;
use App\Models\WeightLog;
use Carbon\Carbon;
use Database\Seeders\VietnameseFoodSeeder;
use Illuminate\Support\Facades\DB;

class DemoDataService
{
    public function __construct(
        private readonly TdeeCalculationService $tdeeService
    ) {}

    /**
     * Xóa sạch dữ liệu tracking của user hiện tại (không đụng user khác hay thực phẩm hệ thống).
     */
    public function clearUserData(User $user): void
    {
        DB::transaction(function () use ($user) {
            DailyLog::where('user_id', $user->id)->delete();
            WeightLog::where('user_id', $user->id)->delete();
            Food::where('user_id', $user->id)->delete();

            $profile = $this->tdeeService->getOrCreateProfile($user);
            $today = $this->tdeeService->todayVn();
            $profile->update([
                'start_date' => $today,
            ]);
        });
    }

    /**
     * Tạo 14 ngày dữ liệu mẫu (ăn uống, bước chân, bài tập, cân nặng) để test ngay biểu đồ & lịch sử.
     */
    public function seedFourteenDays(User $user): void
    {
        // Đảm bảo thư viện thực phẩm chuẩn đã được seed
        if (Food::whereNull('user_id')->count() < 10) {
            (new VietnameseFoodSeeder())->run();
        }

        $todayStr = $this->tdeeService->todayVn();
        $today = Carbon::parse($todayStr, TdeeCalculationService::TIMEZONE);
        $startDate = $today->copy()->subDays(13);

        DB::transaction(function () use ($user, $startDate) {
            DailyLog::where('user_id', $user->id)->delete();
            WeightLog::where('user_id', $user->id)->delete();

            $profile = $this->tdeeService->getOrCreateProfile($user);
            $profile->update([
                'gender' => 'male',
                'age' => 26,
                'height_cm' => 172,
                'start_weight_kg' => 74.0,
                'target_weight_kg' => 68.0,
                'start_date' => $startDate->toDateString(),
                'target_date' => $startDate->copy()->addDays(84)->toDateString(),
                'weekly_goal_kg' => 0.50,
                'daily_deficit_goal' => 550,
            ]);

            $foods = Food::whereNull('user_id')->get()->keyBy('name');
            $pick = fn (string $name) => $foods->get($name) ?? $foods->first();

            // Mô phỏng 14 ngày thực tế (có ngày ăn chuẩn, có ngày hơi sát TDEE, có 1 ngày ăn tiệc vượt TDEE)
            $weightCurve = [
                0 => ['w' => 74.0, 'note' => 'Ngày bắt đầu lộ trình'],
                2 => ['w' => 73.7, 'note' => 'Cân buổi sáng sau khi ngủ dậy'],
                4 => ['w' => 73.5, 'note' => 'Giảm đều'],
                6 => ['w' => 73.8, 'note' => 'Hôm qua ăn lẩu hơi giữ nước'],
                8 => ['w' => 73.2, 'note' => 'Hết giữ nước, xuống rõ rệt'],
                10 => ['w' => 72.9, 'note' => 'Cảm thấy nhẹ người hơn'],
                12 => ['w' => 72.6, 'note' => 'Duy trì tập luyện tốt'],
                13 => ['w' => 72.5, 'note' => 'Cân sáng hôm nay'],
            ];

            foreach ($weightCurve as $dayOffset => $wData) {
                WeightLog::create([
                    'user_id' => $user->id,
                    'log_date' => $startDate->copy()->addDays($dayOffset)->toDateString(),
                    'weight_kg' => $wData['w'],
                    'note' => $wData['note'],
                ]);
            }

            $stepsPlan = [5800, 8200, 6400, 9500, 4200, 10200, 3500, 7600, 8800, 6100, 9200, 7900, 8500, 6800];
            $workoutPlan = [
                0 => ['Gym / Tập kháng lực', 5.5, 45],
                1 => ['Chạy bộ nhẹ', 8.0, 30],
                3 => ['Gym / Tập kháng lực', 5.5, 50],
                5 => ['HIIT / Cardio cường độ cao', 9.0, 25],
                7 => ['Gym / Tập kháng lực', 5.5, 45],
                9 => ['Đạp xe', 7.5, 40],
                11 => ['Gym / Tập kháng lực', 5.5, 50],
                12 => ['Đi bộ nhanh', 4.3, 35],
                13 => ['Gym / Tập kháng lực', 5.5, 40],
            ];

            for ($i = 0; $i < 14; $i++) {
                $dateStr = $startDate->copy()->addDays($i)->toDateString();
                $log = DailyLog::create([
                    'user_id' => $user->id,
                    'log_date' => $dateStr,
                    'steps' => $stepsPlan[$i],
                    'bmr_snapshot' => 0,
                    'tdee_snapshot' => 0,
                ]);

                $refW = $this->tdeeService->getReferenceWeight($user, $dateStr, $profile);

                if (isset($workoutPlan[$i])) {
                    [$wName, $met, $mins] = $workoutPlan[$i];
                    DailyWorkout::create([
                        'daily_log_id' => $log->id,
                        'name' => $wName,
                        'met_value' => $met,
                        'duration_min' => $mins,
                        'kcal_burned' => $this->tdeeService->calculateWorkoutKcal($met, $refW, $mins),
                    ]);
                }

                // Thêm các bữa ăn mẫu
                $addFood = function (string $mealType, string $foodName, float $grams) use ($log, $pick) {
                    $food = $pick($foodName);
                    if (!$food) {
                        return;
                    }
                    $ratio = $grams / 100.0;
                    MealEntry::create([
                        'daily_log_id' => $log->id,
                        'meal_type' => $mealType,
                        'food_id' => $food->id,
                        'food_name' => $food->name,
                        'grams' => $grams,
                        'kcal' => round($food->kcal_per_100g * $ratio, 1),
                        'protein' => round($food->protein_per_100g * $ratio, 1),
                        'carb' => round($food->carb_per_100g * $ratio, 1),
                        'fat' => round($food->fat_per_100g * $ratio, 1),
                        'is_one_time' => false,
                    ]);
                };

                // Sáng
                if ($i % 2 === 0) {
                    $addFood('breakfast', 'Yến mạch cán dẹt (khô)', 60);
                    $addFood('breakfast', 'Sữa tươi không đường', 200);
                    $addFood('breakfast', 'Chuối chín', 100);
                } else {
                    $addFood('breakfast', 'Bánh mì nguyên cám', 80);
                    $addFood('breakfast', 'Trứng gà luộc (nguyên quả)', 120);
                    $addFood('breakfast', 'Cà phê đen không đường', 150);
                }

                // Trưa
                $addFood('lunch', 'Cơm trắng (nấu chín)', $i === 5 ? 250 : 180);
                $addFood('lunch', $i % 3 === 0 ? 'Thịt bò nạc (thăn/bắp)' : 'Ức gà bỏ da (luộc/áp chảo)', 170);
                $addFood('lunch', 'Bông cải xanh (súp lơ xanh)', 150);

                // Tối
                if ($i === 5) {
                    // 1 ngày ăn tiệc ngoài quán (vượt TDEE - hiển thị chấm đỏ trên lịch)
                    MealEntry::create([
                        'daily_log_id' => $log->id,
                        'meal_type' => 'dinner',
                        'food_id' => null,
                        'food_name' => 'Lẩu thái hải sản & đồ nướng (ăn ngoài)',
                        'grams' => null,
                        'kcal' => 1450,
                        'protein' => 65,
                        'carb' => 110,
                        'fat' => 75,
                        'is_one_time' => true,
                    ]);
                } elseif ($i === 9) {
                    // 1 ngày sát TDEE (hiển thị chấm vàng)
                    $addFood('dinner', 'Cơm gạo lứt (nấu chín)', 200);
                    $addFood('dinner', 'Cá hồi phi lê', 180);
                    $addFood('dinner', 'Rau muống luộc', 180);
                    MealEntry::create([
                        'daily_log_id' => $log->id,
                        'meal_type' => 'snack',
                        'food_id' => null,
                        'food_name' => 'Trà sữa ít đường size M',
                        'grams' => null,
                        'kcal' => 380,
                        'protein' => 5,
                        'carb' => 55,
                        'fat' => 14,
                        'is_one_time' => true,
                    ]);
                } else {
                    $addFood('dinner', 'Khoai lang luộc', 180);
                    $addFood('dinner', $i % 2 === 0 ? 'Cá basa phi lê' : 'Thịt thăn heo nạc (chín)', 160);
                    $addFood('dinner', 'Rau muống luộc', 180);
                }

                // Bữa phụ
                if ($i !== 9) {
                    $addFood('snack', 'Sữa chua không đường', 100);
                    $addFood('snack', 'Ổi tươi', 150);
                }

                $this->tdeeService->recalculateDailyLog($log, $profile);
            }
        });
    }
}

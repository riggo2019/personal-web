<?php

namespace App\Http\Controllers\Fitness;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fitness\StoreMealEntryRequest;
use App\Http\Requests\Fitness\UpdateMealEntryRequest;
use App\Models\Food;
use App\Models\MealEntry;
use App\Services\TdeeCalculationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MealEntryController extends Controller
{
    public function __construct(
        private readonly TdeeCalculationService $tdeeService
    ) {}

    public function store(StoreMealEntryRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $date = $data['log_date'] ?? $this->tdeeService->todayVn();
        $mode = $data['mode'];

        $log = $this->tdeeService->getOrCreateDailyLog($user, $date);
        $createdFood = null;

        if ($mode === 'library') {
            $food = Food::visibleTo($user->id)->find($data['food_id']);
            if (!$food) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không tìm thấy thực phẩm hợp lệ trong thư viện của bạn.',
                ], 404);
            }

            $grams = (float) $data['grams'];
            $ratio = $grams / 100.0;

            $entry = MealEntry::create([
                'daily_log_id' => $log->id,
                'meal_type' => $data['meal_type'],
                'food_id' => $food->id,
                'food_name' => $food->name,
                'grams' => round($grams, 2),
                'kcal' => round($food->kcal_per_100g * $ratio, 2),
                'protein' => round($food->protein_per_100g * $ratio, 2),
                'carb' => round($food->carb_per_100g * $ratio, 2),
                'fat' => round($food->fat_per_100g * $ratio, 2),
                'is_one_time' => false,
            ]);
        } elseif ($mode === 'create_reusable') {
            $grams = (float) $data['grams'];
            $ratio = $grams / 100.0;

            [$createdFood, $entry] = DB::transaction(function () use ($user, $log, $data, $grams, $ratio) {
                $food = Food::create([
                    'user_id' => $user->id,
                    'name' => trim($data['name']),
                    'category' => trim($data['category']),
                    'kcal_per_100g' => round((float) $data['kcal_per_100g'], 2),
                    'protein_per_100g' => round((float) ($data['protein_per_100g'] ?? 0), 2),
                    'carb_per_100g' => round((float) ($data['carb_per_100g'] ?? 0), 2),
                    'fat_per_100g' => round((float) ($data['fat_per_100g'] ?? 0), 2),
                    'is_custom' => true,
                ]);

                $meal = MealEntry::create([
                    'daily_log_id' => $log->id,
                    'meal_type' => $data['meal_type'],
                    'food_id' => $food->id,
                    'food_name' => $food->name,
                    'grams' => round($grams, 2),
                    'kcal' => round($food->kcal_per_100g * $ratio, 2),
                    'protein' => round($food->protein_per_100g * $ratio, 2),
                    'carb' => round($food->carb_per_100g * $ratio, 2),
                    'fat' => round($food->fat_per_100g * $ratio, 2),
                    'is_one_time' => false,
                ]);

                return [$food, $meal];
            });
        } else {
            // Mode: one_time — KHÔNG lưu vào bảng foods
            $entry = MealEntry::create([
                'daily_log_id' => $log->id,
                'meal_type' => $data['meal_type'],
                'food_id' => null,
                'food_name' => trim($data['food_name']),
                'grams' => null,
                'kcal' => round((float) $data['kcal'], 2),
                'protein' => round((float) ($data['protein'] ?? 0), 2),
                'carb' => round((float) ($data['carb'] ?? 0), 2),
                'fat' => round((float) ($data['fat'] ?? 0), 2),
                'is_one_time' => true,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => $mode === 'create_reusable'
                ? 'Đã lưu thực phẩm mới vào thư viện và thêm vào bữa ăn.'
                : 'Đã thêm món ăn vào nhật ký.',
            'entry' => $entry,
            'food' => $createdFood,
            'day' => $this->tdeeService->buildDaySummary($user, $date, true),
        ], 201);
    }

    public function update(UpdateMealEntryRequest $request, MealEntry $mealEntry): JsonResponse
    {
        $user = $request->user();
        $log = $mealEntry->dailyLog;

        if (!$log || (int) $log->user_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền chỉnh sửa món ăn này.',
            ], 403);
        }

        $data = $request->validated();

        if (isset($data['meal_type'])) {
            $mealEntry->meal_type = $data['meal_type'];
        }
        if (isset($data['food_name'])) {
            $mealEntry->food_name = trim($data['food_name']);
        }

        if (isset($data['grams']) && $data['grams'] !== null && $mealEntry->food) {
            $grams = (float) $data['grams'];
            $ratio = $grams / 100.0;
            $mealEntry->grams = round($grams, 2);
            $mealEntry->kcal = round($mealEntry->food->kcal_per_100g * $ratio, 2);
            $mealEntry->protein = round($mealEntry->food->protein_per_100g * $ratio, 2);
            $mealEntry->carb = round($mealEntry->food->carb_per_100g * $ratio, 2);
            $mealEntry->fat = round($mealEntry->food->fat_per_100g * $ratio, 2);
        } else {
            if (array_key_exists('kcal', $data)) {
                $mealEntry->kcal = round((float) $data['kcal'], 2);
            }
            if (array_key_exists('protein', $data)) {
                $mealEntry->protein = round((float) $data['protein'], 2);
            }
            if (array_key_exists('carb', $data)) {
                $mealEntry->carb = round((float) $data['carb'], 2);
            }
            if (array_key_exists('fat', $data)) {
                $mealEntry->fat = round((float) $data['fat'], 2);
            }
        }

        $mealEntry->save();
        $date = $log->log_date->toDateString();

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật món ăn.',
            'entry' => $mealEntry,
            'day' => $this->tdeeService->buildDaySummary($user, $date, true),
        ]);
    }

    public function destroy(Request $request, MealEntry $mealEntry): JsonResponse
    {
        $user = $request->user();
        $log = $mealEntry->dailyLog;

        if (!$log || (int) $log->user_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền xóa món ăn này.',
            ], 403);
        }

        $date = $log->log_date->toDateString();
        $mealEntry->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa món ăn khỏi nhật ký.',
            'day' => $this->tdeeService->buildDaySummary($user, $date, true),
        ]);
    }
}

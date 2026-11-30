<?php

namespace App\Http\Controllers\Fitness;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fitness\StoreFoodRequest;
use App\Models\Food;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FoodController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = $request->query('q', '');
        $category = $request->query('category', '');
        $onlyCustom = $request->boolean('only_custom', false);

        $query = Food::visibleTo($user->id)
            ->search($q);

        if ($category !== '' && $category !== 'all') {
            $query->where('category', $category);
        }

        if ($onlyCustom) {
            $query->where('user_id', $user->id)->where('is_custom', true);
        }

        $foods = $query
            ->orderByDesc('is_custom')
            ->orderBy('category')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'foods' => $foods,
        ]);
    }

    public function store(StoreFoodRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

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

        return response()->json([
            'success' => true,
            'message' => 'Đã thêm thực phẩm vào thư viện cá nhân.',
            'food' => $food,
        ], 201);
    }

    public function update(StoreFoodRequest $request, Food $food): JsonResponse
    {
        $user = $request->user();

        if (!$food->is_custom || (int) $food->user_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Chỉ được chỉnh sửa thực phẩm do chính bạn tạo.',
            ], 403);
        }

        $data = $request->validated();
        $food->update([
            'name' => trim($data['name']),
            'category' => trim($data['category']),
            'kcal_per_100g' => round((float) $data['kcal_per_100g'], 2),
            'protein_per_100g' => round((float) ($data['protein_per_100g'] ?? 0), 2),
            'carb_per_100g' => round((float) ($data['carb_per_100g'] ?? 0), 2),
            'fat_per_100g' => round((float) ($data['fat_per_100g'] ?? 0), 2),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Đã cập nhật thực phẩm.',
            'food' => $food->fresh(),
        ]);
    }

    public function destroy(Request $request, Food $food): JsonResponse
    {
        $user = $request->user();

        if (!$food->is_custom || (int) $food->user_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể xóa thực phẩm chuẩn hệ thống hoặc thực phẩm của người dùng khác.',
            ], 403);
        }

        $food->delete();

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa thực phẩm khỏi thư viện.',
        ]);
    }
}

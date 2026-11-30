<?php

namespace App\Http\Controllers\Fitness;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fitness\ImportFoodsRequest;
use App\Http\Requests\Fitness\StoreFoodRequest;
use App\Models\Food;
use App\Services\FoodImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

class FoodController extends Controller
{
    public function __construct(
        private readonly FoodImportService $importService
    ) {}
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

    public function downloadTemplate(string $format): Response
    {
        return match (strtolower($format)) {
            'xlsx' => response($this->importService->generateXlsxTemplate(), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="mau-nhap-thuc-pham.xlsx"',
            ]),
            'csv' => response($this->importService->generateCsvTemplate(), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="mau-nhap-thuc-pham.csv"',
            ]),
            'sql' => response($this->importService->generateSqlTemplate(), 200, [
                'Content-Type' => 'application/sql; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="mau-nhap-thuc-pham.sql"',
            ]),
            default => abort(404, 'Định dạng mẫu không hỗ trợ.'),
        };
    }

    public function import(ImportFoodsRequest $request): JsonResponse
    {
        $user = $request->user();
        $type = $request->validated('type');

        try {
            if ($type === 'excel') {
                $file = $request->file('file');
                $ext = strtolower($file->getClientOriginalExtension());

                if ($ext === 'xlsx') {
                    $rows = $this->importService->parseXlsx($file->getRealPath());
                } elseif (in_array($ext, ['csv', 'txt'], true)) {
                    $rows = $this->importService->parseCsv($file->getRealPath());
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Chỉ hỗ trợ file Excel .xlsx hoặc .csv (không hỗ trợ định dạng .' . $ext . ').',
                    ], 422);
                }
            } else {
                $sqlContent = '';
                if ($request->hasFile('file')) {
                    $sqlContent = (string) file_get_contents($request->file('file')->getRealPath());
                } else {
                    $sqlContent = (string) $request->input('sql_text', '');
                }

                if (trim($sqlContent) === '') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Vui lòng chọn file .sql hoặc dán câu lệnh INSERT INTO foods vào ô bên dưới.',
                    ], 422);
                }

                $rows = $this->importService->parseSql($sqlContent);
            }

            $summary = $this->importService->importRows($user, $rows);

            return response()->json([
                'success' => true,
                'message' => "Hoàn tất nhập dữ liệu: thêm mới {$summary['imported']} món, cập nhật {$summary['updated']} món" . ($summary['skipped'] > 0 ? ", bỏ qua {$summary['skipped']} dòng lỗi." : '.'),
                'summary' => $summary,
            ]);
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}

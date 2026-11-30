<?php

namespace App\Http\Controllers\Fitness;

use App\Http\Controllers\Controller;
use App\Http\Requests\Fitness\StoreWeightLogRequest;
use App\Models\WeightLog;
use App\Services\TdeeCalculationService;
use App\Services\WeightProjectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WeightLogController extends Controller
{
    public function __construct(
        private readonly TdeeCalculationService $tdeeService,
        private readonly WeightProjectionService $projectionService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $range = (string) $request->query('range', 'all');
        $perPage = min(50, max(5, (int) $request->query('per_page', 10)));

        $projection = $this->projectionService->getProjectionData($user, $range);
        $theoryMap = $projection['full_series_map'];

        // Tính delta so với lần cân trước theo thứ tự thời gian tăng dần
        $allOrderedAsc = WeightLog::where('user_id', $user->id)
            ->orderBy('log_date')
            ->get();

        $deltaMap = [];
        $prevWeight = null;
        foreach ($allOrderedAsc as $record) {
            $deltaMap[$record->id] = $prevWeight !== null
                ? round((float) $record->weight_kg - $prevWeight, 2)
                : null;
            $prevWeight = (float) $record->weight_kg;
        }

        $paginated = WeightLog::where('user_id', $user->id)
            ->orderByDesc('log_date')
            ->paginate($perPage);

        $rows = collect($paginated->items())->map(function (WeightLog $w) use ($deltaMap, $theoryMap) {
            $dateStr = $w->log_date->toDateString();
            $theory = $theoryMap[$dateStr] ?? null;
            $actual = round((float) $w->weight_kg, 2);

            return [
                'id' => $w->id,
                'log_date' => $dateStr,
                'weight_kg' => $actual,
                'delta_kg' => $deltaMap[$w->id] ?? null,
                'theoretical_weight' => $theory !== null ? round((float) $theory, 2) : null,
                'variance' => $theory !== null ? round($actual - (float) $theory, 2) : null,
                'note' => $w->note,
            ];
        })->values()->all();

        unset($projection['full_series_map']);

        return response()->json([
            'success' => true,
            'projection' => $projection,
            'history' => [
                'data' => $rows,
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'per_page' => $paginated->perPage(),
            ],
        ]);
    }

    public function store(StoreWeightLogRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $weightLog = WeightLog::updateOrCreate(
            [
                'user_id' => $user->id,
                'log_date' => $data['log_date'],
            ],
            [
                'weight_kg' => round((float) $data['weight_kg'], 2),
                'note' => isset($data['note']) && trim((string) $data['note']) !== ''
                    ? trim((string) $data['note'])
                    : null,
            ]
        );

        // Cập nhật lại BMR & TDEE cho các ngày từ log_date trở đi
        $this->tdeeService->recalculateFromDate($user, $data['log_date']);

        return response()->json([
            'success' => true,
            'message' => 'Đã lưu cân nặng ngày ' . $data['log_date'] . ' và cập nhật BMR/TDEE.',
            'weight_log' => $weightLog,
        ], 201);
    }

    public function destroy(Request $request, WeightLog $weightLog): JsonResponse
    {
        $user = $request->user();

        if ((int) $weightLog->user_id !== (int) $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền xóa bản ghi cân nặng này.',
            ], 403);
        }

        $date = $weightLog->log_date->toDateString();
        $weightLog->delete();

        $this->tdeeService->recalculateFromDate($user, $date);

        return response()->json([
            'success' => true,
            'message' => 'Đã xóa bản ghi cân nặng.',
        ]);
    }
}

<?php

namespace App\Http\Requests\Fitness;

use App\Services\TdeeCalculationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'gender' => ['required', 'in:male,female'],
            'age' => ['required', 'integer', 'min:12', 'max:100'],
            'height_cm' => ['required', 'numeric', 'min:120', 'max:230'],
            'start_weight_kg' => ['required', 'numeric', 'min:30', 'max:250'],
            'target_weight_kg' => ['required', 'numeric', 'min:30', 'max:250'],
            'start_date' => ['required', 'date'],
            'weekly_goal_kg' => ['required', 'numeric', 'min:0', 'max:1.25'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var TdeeCalculationService $tdeeService */
            $tdeeService = app(TdeeCalculationService::class);
            $user = $this->user();
            $today = $tdeeService->todayVn();

            $startWeight = (float) $this->input('start_weight_kg');
            $targetWeight = (float) $this->input('target_weight_kg');
            $weeklyGoal = (float) $this->input('weekly_goal_kg');

            // Dùng cân nặng mới nhất nếu đã có log cân nặng, ngược lại dùng start_weight_kg
            $latestWeight = $user
                ? $user->weightLogs()->orderByDesc('log_date')->value('weight_kg')
                : null;
            $refWeight = $latestWeight !== null ? (float) $latestWeight : $startWeight;

            $eval = $tdeeService->evaluateGoalRealism(
                (string) $this->input('gender'),
                (int) $this->input('age'),
                (float) $this->input('height_cm'),
                $refWeight,
                $targetWeight,
                $weeklyGoal,
                $today
            );

            // Chặn cứng nếu BMI mục tiêu nguy hiểm (< 16.0)
            if ($eval['bmi_target'] < 16.0) {
                $validator->errors()->add(
                    'target_weight_kg',
                    "Cân nặng mục tiêu ({$targetWeight} kg) cho BMI {$eval['bmi_target']} — quá thấp và nguy hiểm cho sức khỏe. Mức lành mạnh tối thiểu là {$eval['min_healthy_weight_kg']} kg."
                );
            }

            // Chặn cứng nếu tốc độ giảm/tăng vượt giới hạn thực tế cho thể trạng
            if ($eval['goal_type'] !== 'maintain') {
                if ($weeklyGoal < $eval['min_weekly_kg']) {
                    $validator->errors()->add(
                        'weekly_goal_kg',
                        "Vui lòng chọn tốc độ tối thiểu {$eval['min_weekly_kg']} kg/tuần khi cân nặng mục tiêu khác cân nặng hiện tại."
                    );
                } elseif ($weeklyGoal > $eval['hard_max_weekly_kg'] + 0.001) {
                    $action = $eval['goal_type'] === 'lose' ? 'giảm' : 'tăng';
                    $validator->errors()->add(
                        'weekly_goal_kg',
                        "Mức {$action} {$weeklyGoal} kg/tuần là phi thực tế với thể trạng hiện tại ({$refWeight} kg). Giới hạn tối đa cho phép là {$eval['hard_max_weekly_kg']} kg/tuần (mức tối ưu: ≤ {$eval['recommended_max_weekly_kg']} kg/tuần)."
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'gender.required' => 'Vui lòng chọn giới tính.',
            'age.min' => 'Tuổi phải từ 12 trở lên.',
            'height_cm.min' => 'Chiều cao tối thiểu là 120 cm.',
            'start_weight_kg.min' => 'Cân nặng bắt đầu không hợp lệ.',
            'target_weight_kg.min' => 'Cân nặng mục tiêu không hợp lệ.',
            'weekly_goal_kg.required' => 'Vui lòng chọn số kg mục tiêu mỗi tuần.',
            'weekly_goal_kg.max' => 'Tốc độ thay đổi cân nặng không được vượt quá 1.25 kg/tuần.',
        ];
    }
}

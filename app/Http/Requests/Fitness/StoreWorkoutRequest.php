<?php

namespace App\Http\Requests\Fitness;

use Illuminate\Foundation\Http\FormRequest;

class StoreWorkoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'log_date' => ['nullable', 'date_format:Y-m-d'],
            'name' => ['required', 'string', 'max:120'],
            'met_value' => ['nullable', 'numeric', 'min:1', 'max:25'],
            'duration_min' => ['required', 'integer', 'min:1', 'max:600'],
            'kcal_burned' => ['nullable', 'numeric', 'min:1', 'max:5000', 'required_without:met_value'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên bài tập.',
            'duration_min.required' => 'Vui lòng nhập thời lượng tập (phút).',
            'kcal_burned.required_without' => 'Vui lòng chọn bài tập có hệ số MET hoặc nhập số kcal đốt cháy.',
        ];
    }
}

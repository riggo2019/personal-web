<?php

namespace App\Http\Requests\Fitness;

use Illuminate\Foundation\Http\FormRequest;

class StoreWeightLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'log_date' => ['required', 'date_format:Y-m-d'],
            'weight_kg' => ['required', 'numeric', 'min:20', 'max:300'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'log_date.required' => 'Vui lòng chọn ngày cân.',
            'weight_kg.required' => 'Vui lòng nhập số cân nặng (kg).',
        ];
    }
}

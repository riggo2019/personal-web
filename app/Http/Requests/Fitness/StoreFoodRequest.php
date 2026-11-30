<?php

namespace App\Http\Requests\Fitness;

use Illuminate\Foundation\Http\FormRequest;

class StoreFoodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:60'],
            'kcal_per_100g' => ['required', 'numeric', 'min:0', 'max:1500'],
            'protein_per_100g' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'carb_per_100g' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fat_per_100g' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên thực phẩm.',
            'category.required' => 'Vui lòng chọn danh mục.',
            'kcal_per_100g.required' => 'Vui lòng nhập Kcal trên 100g.',
        ];
    }
}

<?php

namespace App\Http\Requests\Fitness;

use Illuminate\Foundation\Http\FormRequest;

class StoreMealEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'log_date' => ['nullable', 'date_format:Y-m-d'],
            'meal_type' => ['required', 'in:breakfast,lunch,dinner,snack'],
            'mode' => ['required', 'in:library,create_reusable,one_time'],

            // Mode 1: library
            'food_id' => ['required_if:mode,library', 'nullable', 'integer', 'exists:foods,id'],

            // Mode 1 & 2: grams
            'grams' => ['required_if:mode,library,create_reusable', 'nullable', 'numeric', 'min:1', 'max:5000'],

            // Mode 2: create_reusable
            'name' => ['required_if:mode,create_reusable', 'nullable', 'string', 'max:150'],
            'category' => ['required_if:mode,create_reusable', 'nullable', 'string', 'max:60'],
            'kcal_per_100g' => ['required_if:mode,create_reusable', 'nullable', 'numeric', 'min:0', 'max:1500'],
            'protein_per_100g' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'carb_per_100g' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fat_per_100g' => ['nullable', 'numeric', 'min:0', 'max:100'],

            // Mode 3: one_time
            'food_name' => ['required_if:mode,one_time', 'nullable', 'string', 'max:150'],
            'kcal' => ['required_if:mode,one_time', 'nullable', 'numeric', 'min:0', 'max:10000'],
            'protein' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'carb' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'fat' => ['nullable', 'numeric', 'min:0', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'food_id.required_if' => 'Vui lòng chọn thực phẩm từ thư viện.',
            'grams.required_if' => 'Vui lòng nhập khối lượng (gram).',
            'name.required_if' => 'Vui lòng nhập tên thực phẩm mới.',
            'kcal_per_100g.required_if' => 'Vui lòng nhập năng lượng trên 100g.',
            'food_name.required_if' => 'Vui lòng nhập tên món ăn.',
            'kcal.required_if' => 'Vui lòng nhập tổng số Kcal của món ăn.',
        ];
    }
}

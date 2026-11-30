<?php

namespace App\Http\Requests\Fitness;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMealEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'meal_type' => ['sometimes', 'in:breakfast,lunch,dinner,snack'],
            'food_name' => ['sometimes', 'string', 'max:150'],
            'grams' => ['nullable', 'numeric', 'min:1', 'max:5000'],
            'kcal' => ['sometimes', 'numeric', 'min:0', 'max:10000'],
            'protein' => ['sometimes', 'numeric', 'min:0', 'max:500'],
            'carb' => ['sometimes', 'numeric', 'min:0', 'max:1000'],
            'fat' => ['sometimes', 'numeric', 'min:0', 'max:500'],
        ];
    }
}

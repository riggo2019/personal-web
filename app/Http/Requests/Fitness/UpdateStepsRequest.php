<?php

namespace App\Http\Requests\Fitness;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStepsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'log_date' => ['nullable', 'date_format:Y-m-d'],
            'steps' => ['required', 'integer', 'min:0', 'max:150000'],
        ];
    }
}

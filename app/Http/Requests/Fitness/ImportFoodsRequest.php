<?php

namespace App\Http\Requests\Fitness;

use Illuminate\Foundation\Http\FormRequest;

class ImportFoodsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:excel,sql'],
            'file' => [
                'nullable',
                'file',
                'max:2048',
                'required_if:type,excel',
            ],
            'sql_text' => ['nullable', 'string', 'max:200000'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Vui lòng chọn định dạng nhập (Excel/CSV hoặc SQL).',
            'file.required_if' => 'Vui lòng chọn file Excel (.xlsx) hoặc CSV (.csv) để tải lên.',
            'file.max' => 'Dung lượng file tối đa là 2MB.',
        ];
    }
}

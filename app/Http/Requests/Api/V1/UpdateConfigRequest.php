<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'key_columns' => ['sometimes', 'required', 'array', 'min:1'],
            'key_columns.*' => ['sometimes', 'required', 'string'],
            'normalize_case' => ['sometimes', 'boolean'],
            'normalize_trim' => ['sometimes', 'boolean'],
        ];
    }
}

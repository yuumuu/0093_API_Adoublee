<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'key_columns' => ['required', 'array', 'min:1'],
            'key_columns.*' => ['required', 'string'],
            'normalize_case' => ['sometimes', 'boolean'],
            'normalize_trim' => ['sometimes', 'boolean'],
        ];
    }
}

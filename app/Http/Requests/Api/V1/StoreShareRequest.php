<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreShareRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'report_id' => ['required', 'exists:reports,id'],
            'expires_in_days' => ['required', 'integer', 'in:1,7,30'],
        ];
    }
}

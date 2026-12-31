<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAnalysisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'label' => ['sometimes', 'required', 'string', 'max:255'],
            'config_id' => ['sometimes', 'required', 'exists:configs,id'],
            'ai_consent' => ['sometimes', 'boolean'],
        ];
    }
}

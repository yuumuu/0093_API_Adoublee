<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreAnalysisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'source_id' => ['required', 'exists:sources,id'],
            'config_id' => ['required', 'exists:configs,id'],
            'label' => ['sometimes', 'nullable', 'string', 'max:255'],
            'context' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'ai_consent' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'ai_consent.required' => 'Persetujuan AI (ai_consent) harus diisi.',
            'ai_consent.accepted' => 'Persetujuan AI (ai_consent) harus bernilai true.',
        ];
    }
}

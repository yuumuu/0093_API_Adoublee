<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreSourceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required_without:source_url', 'file', 'max:'.(int) config('adoublee.max_upload_size_kb', 10240)],
            'source_url' => ['required_without:file', 'nullable', 'url'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.max' => 'Ukuran berkas maksimal '.config('adoublee.max_upload_size_kb', 10240).' KB.',
        ];
    }
}

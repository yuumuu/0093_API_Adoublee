<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportGroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key_value' => $this->key_value,
            'row_numbers' => $this->row_numbers,
            'row_count' => $this->row_count,
        ];
    }
}

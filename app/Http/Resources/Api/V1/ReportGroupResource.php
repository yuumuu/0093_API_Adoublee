<?php

namespace App\Http\Resources\Api\V1;

use App\Models\ReportGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ReportGroup */
class ReportGroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key_value' => $this->key_value,
            'row_numbers' => $this->row_numbers,
            'row_count' => $this->row_count,
            'match_type' => $this->match_type ?? 'exact',
            'reason' => $this->reason,
        ];
    }
}

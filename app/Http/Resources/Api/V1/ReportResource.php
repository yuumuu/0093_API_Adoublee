<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Report;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Report */
class ReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'analysis_id' => $this->analysis_id,
            'title' => $this->title,
            'notes' => $this->notes,
            'summary' => $this->summary,
            'ai_generated' => $this->summary !== null && $this->summary !== '',
            'duplicate_group_count' => $this->duplicate_group_count,
            'affected_row_count' => $this->affected_row_count,
            'ai_model' => $this->ai_model,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

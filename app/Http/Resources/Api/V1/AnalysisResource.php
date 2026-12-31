<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Analysis;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Analysis */
class AnalysisResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'source_id' => $this->source_id,
            'config_id' => $this->config_id,
            'label' => $this->label,
            'context' => $this->context,
            'status' => $this->status,
            'ai_status' => $this->ai_status ?? 'pending',
            'ai_error' => $this->ai_error,
            'ai_retry_after_at' => $this->ai_retry_after_at,
            'ai_consent_at' => $this->ai_consent_at,
            'error_message' => $this->error_message,
            'hidden_at' => $this->hidden_at,
            'started_at' => $this->started_at,
            'finished_at' => $this->finished_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

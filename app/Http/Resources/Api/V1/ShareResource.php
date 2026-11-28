<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Share;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Share */
class ShareResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'report_id' => $this->report_id,
            'token_hash' => null, // never expose
            'expires_at' => $this->expires_at,
            'revoked_at' => $this->revoked_at,
            'is_active' => $this->resource->isActive(),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Config;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Config */
class ConfigResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'key_columns' => $this->key_columns,
            'normalize_case' => $this->normalize_case,
            'normalize_trim' => $this->normalize_trim,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

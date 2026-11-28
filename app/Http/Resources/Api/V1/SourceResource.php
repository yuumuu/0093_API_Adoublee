<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Source;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Source */
class SourceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'name' => $this->name,
            'original_name' => $this->original_name,
            'storage_path' => $this->storage_path,
            'source_url' => $this->source_url,
            'sheet_gid' => $this->sheet_gid,
            'columns' => $this->columns,
            'row_count' => $this->row_count,
            'status' => $this->status,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

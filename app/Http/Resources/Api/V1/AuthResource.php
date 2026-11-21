<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'access_token' => data_get($this->resource, 'access_token'),
            'refresh_token' => data_get($this->resource, 'refresh_token'),
            'expires_in' => data_get($this->resource, 'expires_in'),
            'token_type' => 'Bearer',
        ];
    }
}

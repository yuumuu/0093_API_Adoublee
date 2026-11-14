<?php

namespace App\Http\Support;

use Illuminate\Http\JsonResponse;

class ApiProblem
{
    public static function respond(
        int $status,
        string $title,
        ?string $detail = null,
        string $type = 'about:blank',
        ?string $instance = null,
        array $headers = [],
    ): JsonResponse {
        $payload = [
            'type' => $type,
            'title' => $title,
            'status' => $status,
        ];

        if ($detail !== null) {
            $payload['detail'] = $detail;
        }

        if ($instance !== null) {
            $payload['instance'] = $instance;
        }

        return response()->json(
            $payload,
            $status,
            array_merge(['Content-Type' => 'application/problem+json'], $headers),
        );
    }
}

<?php

namespace App\Http\Support;

use Illuminate\Http\JsonResponse;

class ApiProblem
{
    /**
     * @param  array<string, string>  $headers
     */
    public static function respond(
        int $status,
        string $title,
        ?string $detail = null,
        string $type = 'about:blank',
        ?string $instance = null,
        array $headers = [],
        ?string $code = null,
        ?int $retryAfter = null,
    ): JsonResponse {
        $payload = [
            'type' => $type,
            'title' => $title,
            'status' => $status,
        ];

        if ($code !== null) {
            $payload['code'] = $code;
        }

        if ($detail !== null) {
            $payload['detail'] = $detail;
        }

        if ($retryAfter !== null) {
            $payload['retry_after'] = $retryAfter;
            $headers['Retry-After'] = (string) $retryAfter;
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

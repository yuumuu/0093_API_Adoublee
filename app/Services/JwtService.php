<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class JwtService
{
    public const ALGORITHM = 'HS256';

    private string $secret;

    private int $accessTtlMinutes;

    public function __construct(?string $secret = null, ?int $accessTtlMinutes = null)
    {
        $this->secret = $secret ?? (string) config('jwt.secret', '');
        if ($this->secret === '') {
            $this->secret = (string) config('app.key', '');
        }
        $this->accessTtlMinutes = $accessTtlMinutes ?? (int) config('jwt.access_ttl_minutes', 15);
    }

    /**
     * Encode a JWT access token with the given claims.
     */
    public function encode(array $payload): string
    {
        $now = time();
        $claims = array_merge([
            'iat' => $now,
            'exp' => $now + ($this->accessTtlMinutes * 60),
            'jti' => bin2hex(random_bytes(16)),
        ], $payload);

        $token = $this->base64UrlEncode(json_encode(['alg' => self::ALGORITHM, 'typ' => 'JWT']))
            .'.'
            .$this->base64UrlEncode(json_encode($claims));
        $token .= '.'.$this->sign($token);

        return $token;
    }

    /**
     * Decode and validate a JWT access token. Returns the claims array, or null when invalid.
     */
    public function validate(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$headerB64, $payloadB64, $signature] = $parts;

        $decodedHeader = $this->base64UrlDecode($headerB64);
        $decodedPayload = $this->base64UrlDecode($payloadB64);
        if ($decodedHeader === false || $decodedPayload === false) {
            return null;
        }

        $header = json_decode($decodedHeader, true);
        $payload = json_decode($decodedPayload, true);
        if (! is_array($header) || ! is_array($payload)) {
            return null;
        }

        if (($header['alg'] ?? null) !== self::ALGORITHM) {
            return null;
        }

        if (! $this->verifySignature($headerB64.'.'.$payloadB64, $signature)) {
            return null;
        }

        if (isset($payload['exp']) && (int) $payload['exp'] < time()) {
            return null;
        }

        if (isset($payload['jti']) && Cache::has('jwt.blacklist:'.$payload['jti'])) {
            return null;
        }

        return $payload;
    }

    /**
     * Blacklist an active access token until its expiration time.
     */
    public function blacklist(string $token): void
    {
        $payload = $this->validate($token);
        if (! is_array($payload) || empty($payload['jti'])) {
            return;
        }

        $ttl = max(1, (int) ($payload['exp'] ?? time()) - time());
        Cache::put('jwt.blacklist:'.$payload['jti'], true, $ttl);
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string|false
    {
        $data = strtr($data, '-_', '+/');
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        return base64_decode($data, true);
    }

    private function sign(string $data): string
    {
        return $this->base64UrlEncode(hash_hmac('sha256', $data, $this->secret, true));
    }

    private function verifySignature(string $signingInput, string $signature): bool
    {
        if (! isset($signature[0])) {
            return false;
        }
        $expected = $this->sign($signingInput);
        if (strlen($expected) !== strlen($signature)) {
            return false;
        }

        return hash_equals($expected, $signature);
    }

    public function setSecret(string $secret): void
    {
        $this->secret = $secret;
    }

    public function setAccessTtlMinutes(int $minutes): void
    {
        $this->accessTtlMinutes = $minutes;
    }
}

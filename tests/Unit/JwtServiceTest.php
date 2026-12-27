<?php

use App\Services\JwtService;
use Tests\TestCase;

uses(TestCase::class);

it('encodes and validates a signed HS256 JWT token', function () {
    $jwt = new JwtService('test-secret-key', 15);
    $token = $jwt->encode(['sub' => 42, 'role' => 'user']);

    $payload = $jwt->validate($token);

    expect($payload)->toBeArray()
        ->and($payload['sub'])->toBe(42)
        ->and($payload['role'])->toBe('user')
        ->and($payload)->toHaveKeys(['iat', 'exp', 'jti']);
});

it('rejects a tampered JWT signature', function () {
    $jwt = new JwtService('test-secret-key', 15);
    $token = $jwt->encode(['sub' => 42]);

    $parts = explode('.', $token);
    $parts[2] = str_repeat('a', strlen($parts[2]));

    expect($jwt->validate(implode('.', $parts)))->toBeNull();
});

it('rejects JWT tokens with alg none', function () {
    $jwt = new JwtService('test-secret-key', 15);
    $header = rtrim(strtr(base64_encode(json_encode(['alg' => 'none', 'typ' => 'JWT'])), '+/', '-_'), '=');
    $payload = rtrim(strtr(base64_encode(json_encode(['sub' => 1, 'exp' => time() + 600])), '+/', '-_'), '=');

    expect($jwt->validate("{$header}.{$payload}."))->toBeNull();
});

it('rejects expired JWT tokens', function () {
    $jwt = new JwtService('test-secret-key', 15);
    $token = $jwt->encode(['sub' => 1, 'exp' => time() - 10]);

    expect($jwt->validate($token))->toBeNull();
});

it('rejects blacklisted JWT tokens after logout', function () {
    $jwt = new JwtService('test-secret-key', 15);
    $token = $jwt->encode(['sub' => 7]);

    expect($jwt->validate($token))->not->toBeNull();

    $jwt->blacklist($token);

    expect($jwt->validate($token))->toBeNull();
});

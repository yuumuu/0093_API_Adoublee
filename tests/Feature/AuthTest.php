<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuthService;
use App\Services\JwtService;

beforeEach(function () {
    $this->baseUrl = '/api/v1';
});

it('registers a new user and returns user + token', function () {
    $payload = [
        'name' => 'Rina Test',
        'email' => 'rina@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ];

    $response = $this->postJson("{$this->baseUrl}/auth/register", $payload);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'user' => ['id', 'name', 'email', 'role', 'is_active'],
            'access_token',
            'refresh_token',
            'expires_in',
        ]);

    expect($response->json('user.email'))->toBe('rina@example.com');
    expect($response->json('user.role'))->toBe('user');
    expect($response->json('user.is_active'))->toBe(true);
    expect(User::where('email', 'rina@example.com')->exists())->toBeTrue();
});

it('rejects registration with validation errors', function () {
    $response = $this->postJson("{$this->baseUrl}/auth/register", []);

    $response->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonStructure(['type', 'title', 'status', 'detail']);
});

it('rejects registration with duplicate email', function () {
    User::factory()->create(['email' => 'dup@example.com']);

    $response = $this->postJson("{$this->baseUrl}/auth/register", [
        'name' => 'Dup',
        'email' => 'dup@example.com',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertStatus(422);
});

it('logs in and returns access_token, refresh_token, expires_in', function () {
    $user = User::factory()->create([
        'email' => 'login@example.com',
        'password' => bcrypt('secret123'),
        'is_active' => true,
    ]);

    $response = $this->postJson("{$this->baseUrl}/auth/login", [
        'email' => 'login@example.com',
        'password' => 'secret123',
    ]);

    $response->assertStatus(200)
        ->assertJsonStructure([
            'access_token',
            'refresh_token',
            'expires_in',
            'token_type',
        ]);

    expect($response->json('expires_in'))->toBe(15 * 60);
});

it('rejects login with invalid credentials', function () {
    User::factory()->create(['email' => 'bad@example.com', 'password' => bcrypt('secret123')]);

    $response = $this->postJson("{$this->baseUrl}/auth/login", [
        'email' => 'bad@example.com',
        'password' => 'wrong',
    ]);

    $response->assertStatus(401)
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('rejects login for inactive account', function () {
    User::factory()->create([
        'email' => 'inactive@example.com',
        'password' => bcrypt('secret123'),
        'is_active' => false,
    ]);

    $response = $this->postJson("{$this->baseUrl}/auth/login", [
        'email' => 'inactive@example.com',
        'password' => 'secret123',
    ]);

    $response->assertStatus(401);
});

it('enforces login rate limit per email and per IP', function () {
    User::factory()->create(['email' => 'ratelimit@example.com', 'password' => bcrypt('secret123')]);

    // 5 failed attempts
    for ($i = 0; $i < 5; $i++) {
        $this->postJson("{$this->baseUrl}/auth/login", [
            'email' => 'ratelimit@example.com',
            'password' => 'wrong',
        ])->assertStatus(401);
    }

    // 6th attempt should be rate limited (429)
    $response = $this->postJson("{$this->baseUrl}/auth/login", [
        'email' => 'ratelimit@example.com',
        'password' => 'wrong',
    ]);

    $response->assertStatus(429)
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('rotates refresh token and invalidates the old one', function () {
    $service = app(AuthService::class);

    $user = User::factory()->create(['is_active' => true]);
    $result = $service->register([
        'name' => 'Rotator',
        'email' => 'rotate@example.com',
        'password' => 'secret123',
    ]);

    $oldRefresh = $result['refresh_token'];

    // First refresh succeeds and rotates
    $refreshed = $service->refresh($oldRefresh);
    expect($refreshed['refresh_token'])->not->toBe($oldRefresh);

    // Old refresh token can no longer be used
    $this->postJson("{$this->baseUrl}/auth/refresh", [
        'refresh_token' => $oldRefresh,
    ])->assertStatus(401);

    // New refresh token works
    $this->postJson("{$this->baseUrl}/auth/refresh", [
        'refresh_token' => $refreshed['refresh_token'],
    ])->assertStatus(200);
});

it('rejects refresh with invalid token', function () {
    $response = $this->postJson("{$this->baseUrl}/auth/refresh", [
        'refresh_token' => 'invalid-token',
    ]);

    $response->assertStatus(401);
});

it('logs out, revokes refresh tokens, and blacklists the access token', function () {
    $user = User::factory()->create(['is_active' => true]);
    $token = app(JwtService::class)->encode(['sub' => $user->id, 'role' => $user->role]);

    $response = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/auth/logout");

    $response->assertStatus(204);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/me")
        ->assertStatus(401);
});

it('returns 401 for unauthenticated requests', function () {
    $this->getJson("{$this->baseUrl}/me")->assertStatus(401);
    $this->getJson("{$this->baseUrl}/sources")->assertStatus(401);
});

it('records an audit log entry when login fails and rejects refresh for inactive users', function () {
    $user = User::factory()->create([
        'email' => 'auditfail@example.com',
        'password' => bcrypt('secret123'),
        'is_active' => true,
    ]);

    $this->postJson("{$this->baseUrl}/auth/login", [
        'email' => 'auditfail@example.com',
        'password' => 'wrong-password',
    ])->assertStatus(401);

    expect(AuditLog::where('action', 'login.failed')->where('actor_id', $user->id)->exists())->toBeTrue();

    $tokens = app(AuthService::class)->login([
        'email' => 'auditfail@example.com',
        'password' => 'secret123',
    ], '127.0.0.1');

    $user->update(['is_active' => false]);

    $this->postJson("{$this->baseUrl}/auth/refresh", [
        'refresh_token' => $tokens['refresh_token'],
    ])->assertStatus(401)
        ->assertHeader('Content-Type', 'application/problem+json');
});

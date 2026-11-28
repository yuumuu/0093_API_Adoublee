<?php

use App\Models\User;

beforeEach(function () {
    $this->baseUrl = '/api/v1';
});

it('returns authenticated user profile on GET /me', function () {
    $user = User::factory()->create(['name' => 'Budi', 'email' => 'budi@example.com']);

    $response = $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->getJson("{$this->baseUrl}/me");

    $response->assertStatus(200)
        ->assertJsonPath('data.email', 'budi@example.com')
        ->assertJsonPath('data.name', 'Budi');
});

it('updates authenticated user name on PATCH /me', function () {
    $user = User::factory()->create(['name' => 'Lama']);

    $response = $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->patchJson("{$this->baseUrl}/me", ['name' => 'Baru']);

    $response->assertStatus(200)
        ->assertJsonPath('data.name', 'Baru');

    expect($user->fresh()->name)->toBe('Baru');
});

it('validates PATCH /me payload with 422 problem+json', function () {
    $user = User::factory()->create();

    $response = $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->patchJson("{$this->baseUrl}/me", ['name' => '']);

    $response->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('rejects unauthenticated access to /me with 401', function () {
    $this->getJson("{$this->baseUrl}/me")->assertStatus(401);
    $this->patchJson("{$this->baseUrl}/me", ['name' => 'X'])->assertStatus(401);
});

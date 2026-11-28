<?php

use App\Models\Config;
use App\Models\User;

beforeEach(function () {
    $this->baseUrl = '/api/v1';
});

it('performs full CRUD on configs for owner', function () {
    $user = User::factory()->create();
    $token = jwtFor($user);

    // Create
    $create = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/configs", [
            'name' => 'Email Check',
            'key_columns' => ['email'],
            'normalize_case' => true,
            'normalize_trim' => true,
        ]);

    $create->assertStatus(201)->assertJsonPath('name', 'Email Check');
    $id = $create->json('id');

    // Index
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/configs")
        ->assertStatus(200)
        ->assertJsonCount(1, 'data');

    // Show
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/configs/{$id}")
        ->assertStatus(200);

    // Update
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->patchJson("{$this->baseUrl}/configs/{$id}", ['name' => 'Updated Check'])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Updated Check');

    // Delete
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson("{$this->baseUrl}/configs/{$id}")
        ->assertStatus(204);
});

it('validates key_columns on config store with 422', function () {
    $user = User::factory()->create();

    $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->postJson("{$this->baseUrl}/configs", [
            'name' => 'Invalid',
            'key_columns' => [],
        ])
        ->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('returns 404 for another user config and allows admin bypass', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);
    $config = Config::factory()->create(['user_id' => $owner->id]);

    $this->withHeader('Authorization', 'Bearer '.jwtFor($other))
        ->getJson("{$this->baseUrl}/configs/{$config->id}")
        ->assertStatus(404);

    $this->withHeader('Authorization', 'Bearer '.jwtFor($admin))
        ->getJson("{$this->baseUrl}/configs/{$config->id}")
        ->assertStatus(200);
});

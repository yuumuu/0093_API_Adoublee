<?php

use App\Models\Analysis;
use App\Models\Source;
use App\Models\User;

beforeEach(function () {
    $this->baseUrl = '/api/v1';
});

it('lists only visible history items for the authenticated user and supports filters', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $sourceA = Source::factory()->create(['user_id' => $user->id]);
    $sourceB = Source::factory()->create(['user_id' => $user->id]);

    $visible = Analysis::factory()->create([
        'user_id' => $user->id,
        'source_id' => $sourceA->id,
        'created_at' => now()->subDays(2),
    ]);

    Analysis::factory()->create([
        'user_id' => $user->id,
        'source_id' => $sourceB->id,
        'created_at' => now()->subDays(10),
    ]);

    Analysis::factory()->create([
        'user_id' => $user->id,
        'source_id' => $sourceA->id,
        'hidden_at' => now(),
    ]);

    Analysis::factory()->create(['user_id' => $other->id]);

    $token = jwtFor($user);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/history")
        ->assertStatus(200)
        ->assertJsonCount(2, 'data');

    $filtered = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/history?source_id={$sourceA->id}&from=".now()->subDays(5)->toDateString().'&to='.now()->toDateString());

    $filtered->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $visible->id);
});

it('hides an analysis from history on DELETE without deleting the record', function () {
    $user = User::factory()->create();
    $analysis = Analysis::factory()->create(['user_id' => $user->id]);
    $token = jwtFor($user);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson("{$this->baseUrl}/history/{$analysis->id}")
        ->assertStatus(204);

    expect($analysis->fresh()->hidden_at)->not->toBeNull();

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/history")
        ->assertStatus(200)
        ->assertJsonCount(0, 'data');
});

it('returns 404 when deleting another user history item', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $analysis = Analysis::factory()->create(['user_id' => $owner->id]);

    $this->withHeader('Authorization', 'Bearer '.jwtFor($other))
        ->deleteJson("{$this->baseUrl}/history/{$analysis->id}")
        ->assertStatus(404);
});

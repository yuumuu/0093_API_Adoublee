<?php

use App\Models\Report;
use App\Models\Share;
use App\Models\User;

beforeEach(function () {
    $this->baseUrl = '/api/v1';
});

it('creates a share returning plain token once, stores sha256 hash, updates expiry, and revokes', function () {
    $user = User::factory()->create();
    $token = jwtFor($user);
    $report = Report::factory()->create(['user_id' => $user->id]);

    // Create with 7 days expiry
    $res = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/shares", [
            'report_id' => $report->id,
            'expires_in_days' => 7,
        ]);

    $res->assertStatus(201)
        ->assertJsonStructure(['token', 'url', 'expires_at', 'share']);

    $plainToken = $res->json('token');
    $shareId = $res->json('share.id');
    $share = Share::find($shareId);

    expect($share->token_hash)->toBe(hash('sha256', $plainToken));

    // Show does not expose plain token or token_hash
    $show = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/shares/{$shareId}");
    $show->assertStatus(200);
    expect($show->json('data.token'))->toBeNull();
    expect($show->json('data.token_hash'))->toBeNull();

    // Update expiry (1 / 7 / 30)
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->patchJson("{$this->baseUrl}/shares/{$shareId}", ['expires_in_days' => 30])
        ->assertStatus(200);

    // Revoke
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/shares/{$shareId}/revoke")
        ->assertStatus(200);

    expect($share->fresh()->revoked_at)->not->toBeNull();
});

it('validates expires_in_days only accepts 1, 7, or 30', function () {
    $user = User::factory()->create();
    $report = Report::factory()->create(['user_id' => $user->id]);

    $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->postJson("{$this->baseUrl}/shares", [
            'report_id' => $report->id,
            'expires_in_days' => 14,
        ])
        ->assertStatus(422)
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('returns 404 when accessing or revoking another user share', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $share = Share::factory()->create(['user_id' => $owner->id]);

    $token = jwtFor($other);
    $this->withHeader('Authorization', 'Bearer '.$token)->getJson("{$this->baseUrl}/shares/{$share->id}")->assertStatus(404);
    $this->withHeader('Authorization', 'Bearer '.$token)->postJson("{$this->baseUrl}/shares/{$share->id}/revoke")->assertStatus(404);
});

<?php

use App\Models\Report;
use App\Models\Share;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->baseUrl = '/api/v1';
});

it('returns 200 for active public share token', function () {
    $plain = Str::random(48);
    $report = Report::factory()->create(['title' => 'Publik Report']);
    Share::factory()->create([
        'user_id' => $report->user_id,
        'report_id' => $report->id,
        'token_hash' => hash('sha256', $plain),
        'expires_at' => now()->addDays(7),
        'revoked_at' => null,
    ]);

    $this->getJson("{$this->baseUrl}/public/shares/{$plain}")
        ->assertStatus(200);
});

it('returns identical 404 for invalid, expired, and revoked tokens', function () {
    $report = Report::factory()->create();

    $expiredPlain = Str::random(48);
    Share::factory()->create([
        'user_id' => $report->user_id,
        'report_id' => $report->id,
        'token_hash' => hash('sha256', $expiredPlain),
        'expires_at' => now()->subMinute(),
        'revoked_at' => null,
    ]);

    $revokedPlain = Str::random(48);
    Share::factory()->create([
        'user_id' => $report->user_id,
        'report_id' => $report->id,
        'token_hash' => hash('sha256', $revokedPlain),
        'expires_at' => now()->addDays(7),
        'revoked_at' => now(),
    ]);

    $r1 = $this->getJson("{$this->baseUrl}/public/shares/nonexistent-token")->assertStatus(404)->json();
    $r2 = $this->getJson("{$this->baseUrl}/public/shares/{$expiredPlain}")->assertStatus(404)->json();
    $r3 = $this->getJson("{$this->baseUrl}/public/shares/{$revokedPlain}")->assertStatus(404)->json();

    expect($r1['status'])->toBe(404);
    expect($r2['status'])->toBe(404);
    expect($r3['status'])->toBe(404);
    expect($r1['title'])->toBe($r2['title'])->toBe($r3['title']);
});

it('rate limits public share endpoint at 60 requests per minute per IP', function () {
    for ($i = 0; $i < 60; $i++) {
        $this->getJson("{$this->baseUrl}/public/shares/missing-{$i}")->assertStatus(404);
    }

    $this->getJson("{$this->baseUrl}/public/shares/missing-61")
        ->assertStatus(429)
        ->assertHeader('Content-Type', 'application/problem+json');
});

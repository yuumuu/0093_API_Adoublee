<?php

use App\Models\Report;
use App\Models\ReportGroup;
use App\Models\User;

beforeEach(function () {
    $this->baseUrl = '/api/v1';
});

it('shows report detail, paginates groups, exports CSV, updates, and deletes', function () {
    $user = User::factory()->create();
    $token = jwtFor($user);

    $report = Report::factory()->create(['user_id' => $user->id, 'title' => 'Laporan Awal']);
    ReportGroup::factory()->count(3)->create(['report_id' => $report->id]);

    // Detail
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/reports/{$report->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.title', 'Laporan Awal');

    // Groups pagination
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/reports/{$report->id}/groups?per_page=2")
        ->assertStatus(200)
        ->assertJsonCount(2, 'data');

    // Export CSV
    $export = $this->withHeader('Authorization', 'Bearer '.$token)
        ->get("{$this->baseUrl}/reports/{$report->id}/export?format=csv");
    $export->assertStatus(200)
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

    // Update
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->patchJson("{$this->baseUrl}/reports/{$report->id}", ['title' => 'Laporan Baru'])
        ->assertStatus(200)
        ->assertJsonPath('data.title', 'Laporan Baru');

    // Delete
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson("{$this->baseUrl}/reports/{$report->id}")
        ->assertStatus(204);
});

it('returns 404 when accessing another user report', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $report = Report::factory()->create(['user_id' => $owner->id]);

    $this->withHeader('Authorization', 'Bearer '.jwtFor($other))
        ->getJson("{$this->baseUrl}/reports/{$report->id}")
        ->assertStatus(404);
});

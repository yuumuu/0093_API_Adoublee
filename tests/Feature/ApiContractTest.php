<?php

use App\Models\Share;
use App\Models\User;

beforeEach(function () {
    $this->baseUrl = '/api/v1';
});

it('returns enriched metadata on GET /api/v1 root endpoint', function () {
    $this->getJson($this->baseUrl)
        ->assertStatus(200)
        ->assertJsonStructure(['name', 'version', 'status', 'documentation', 'timestamp'])
        ->assertJson([
            'name' => 'Adoublee API',
            'version' => 'v1',
            'status' => 'ok',
            'documentation' => '/openapi.yaml',
        ]);
});

it('returns 405 problem+json for unimplemented apiResource actions', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $share = Share::factory()->create(['user_id' => $admin->id]);
    $token = jwtFor($admin);

    $requests = [
        ['POST', "{$this->baseUrl}/reports"],
        ['DELETE', "{$this->baseUrl}/shares/{$share->id}"],
        ['POST', "{$this->baseUrl}/admin/sources"],
        ['POST', "{$this->baseUrl}/admin/analyses"],
        ['POST', "{$this->baseUrl}/admin/reports"],
        ['POST', "{$this->baseUrl}/admin/shares"],
    ];

    foreach ($requests as [$method, $uri]) {
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->json($method, $uri)
            ->assertStatus(405)
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonStructure(['type', 'title', 'status', 'detail']);
    }
});

<?php

use App\Models\Analysis;
use App\Models\Report;
use App\Models\Share;
use App\Models\Source;
use App\Models\User;

beforeEach(function () {
    $this->baseUrl = '/api/v1';
});

it('forbids non-admin users from accessing admin endpoints with 403', function () {
    $user = User::factory()->create(['role' => 'user']);
    $token = jwtFor($user);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/admin/users")
        ->assertStatus(403)
        ->assertHeader('Content-Type', 'application/problem+json');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/admin/audit-logs")
        ->assertStatus(403);
});

it('allows admin to manage users, toggle active, and prevents self-delete or self-deactivate', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $token = jwtFor($admin);

    // Create user
    $create = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/admin/users", [
            'name' => 'Target User',
            'email' => 'target@example.com',
            'password' => 'password123',
            'role' => 'user',
        ]);
    $create->assertStatus(201);
    $userId = $create->json('id');

    // Filter users
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/admin/users?role=user")
        ->assertStatus(200)
        ->assertJsonCount(1, 'data');

    // Update user
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->patchJson("{$this->baseUrl}/admin/users/{$userId}", ['name' => 'Renamed'])
        ->assertStatus(200)
        ->assertJsonPath('data.name', 'Renamed');

    // Toggle active
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/admin/users/{$userId}/toggle-active")
        ->assertStatus(200)
        ->assertJsonPath('data.is_active', false);

    // Delete other user
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson("{$this->baseUrl}/admin/users/{$userId}")
        ->assertStatus(204);

    // Self-delete / self-toggle returns 409
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson("{$this->baseUrl}/admin/users/{$admin->id}")
        ->assertStatus(409);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/admin/users/{$admin->id}/toggle-active")
        ->assertStatus(409);
});

it('allows admin to list, filter by user_id, view, update, and delete resources and view audit logs', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $u1 = User::factory()->create();
    $u2 = User::factory()->create();
    $token = jwtFor($admin);

    $s1 = Source::factory()->create(['user_id' => $u1->id]);
    Source::factory()->create(['user_id' => $u2->id]);

    $a1 = Analysis::factory()->create(['user_id' => $u1->id, 'source_id' => $s1->id]);
    $r1 = Report::factory()->create(['user_id' => $u1->id, 'analysis_id' => $a1->id]);
    $sh1 = Share::factory()->create(['user_id' => $u1->id, 'report_id' => $r1->id]);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/admin/sources?user_id={$u1->id}")
        ->assertStatus(200)
        ->assertJsonCount(1, 'data');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->patchJson("{$this->baseUrl}/admin/sources/{$s1->id}", ['name' => 'Admin Rename'])
        ->assertStatus(200);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/admin/analyses?user_id={$u1->id}")
        ->assertStatus(200);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/admin/reports?user_id={$u1->id}")
        ->assertStatus(200);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/admin/shares?user_id={$u1->id}")
        ->assertStatus(200);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/admin/shares/{$sh1->id}/revoke")
        ->assertStatus(200);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/admin/audit-logs")
        ->assertStatus(200);
});

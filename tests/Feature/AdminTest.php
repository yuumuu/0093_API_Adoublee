<?php

use App\Models\Analysis;
use App\Models\AuditLog;
use App\Models\Config;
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

it('allows admin to delete shares, update analyses with owner config, and filter audit logs', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $owner = User::factory()->create();
    $token = jwtFor($admin);

    $source = Source::factory()->create(['user_id' => $owner->id]);
    $configA = Config::factory()->create(['user_id' => $owner->id]);
    $configB = Config::factory()->create(['user_id' => $owner->id]);
    $analysis = Analysis::factory()->create([
        'user_id' => $owner->id,
        'source_id' => $source->id,
        'config_id' => $configA->id,
        'status' => 'done',
    ]);
    $report = Report::factory()->create(['user_id' => $owner->id, 'analysis_id' => $analysis->id]);
    $share = Share::factory()->create(['user_id' => $owner->id, 'report_id' => $report->id]);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->patchJson("{$this->baseUrl}/admin/analyses/{$analysis->id}", [
            'label' => 'Updated by Admin',
            'config_id' => $configB->id,
        ])
        ->assertStatus(200)
        ->assertJsonPath('data.label', 'Updated by Admin')
        ->assertJsonPath('data.config_id', $configB->id);

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->deleteJson("{$this->baseUrl}/admin/shares/{$share->id}")
        ->assertStatus(204);

    expect(Share::find($share->id))->toBeNull();

    AuditLog::create([
        'actor_id' => $admin->id,
        'action' => 'custom.old',
        'target_type' => Share::class,
        'target_id' => $share->id,
        'ip' => '127.0.0.1',
        'created_at' => now()->subDays(10),
    ]);

    $logs = $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/admin/audit-logs?action=admin.share.deleted&from=".now()->subDay()->toDateString().'&to='.now()->toDateString());

    $logs->assertStatus(200)
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.action', 'admin.share.deleted')
        ->assertJsonPath('data.0.actor.id', $admin->id);
});

it('allows admin to monitor all users data across primary list endpoints', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $u1 = User::factory()->create();
    $u2 = User::factory()->create();

    $s1 = Source::factory()->create(['user_id' => $u1->id]);
    $s2 = Source::factory()->create(['user_id' => $u2->id]);
    $c1 = Config::factory()->create(['user_id' => $u1->id]);
    $c2 = Config::factory()->create(['user_id' => $u2->id]);
    $a1 = Analysis::factory()->create(['user_id' => $u1->id, 'source_id' => $s1->id, 'config_id' => $c1->id]);
    $a2 = Analysis::factory()->create(['user_id' => $u2->id, 'source_id' => $s2->id, 'config_id' => $c2->id]);
    $r1 = Report::factory()->create(['user_id' => $u1->id, 'analysis_id' => $a1->id]);
    $r2 = Report::factory()->create(['user_id' => $u2->id, 'analysis_id' => $a2->id]);
    Share::factory()->create(['user_id' => $u1->id, 'report_id' => $r1->id]);
    Share::factory()->create(['user_id' => $u2->id, 'report_id' => $r2->id]);

    $adminToken = jwtFor($admin);
    foreach (['sources', 'configs', 'analyses', 'reports', 'shares', 'history'] as $endpoint) {
        $this->withHeader('Authorization', 'Bearer '.$adminToken)
            ->getJson("{$this->baseUrl}/{$endpoint}")
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    $userToken = jwtFor($u1);
    foreach (['sources', 'configs', 'analyses', 'reports', 'shares', 'history'] as $endpoint) {
        $this->withHeader('Authorization', 'Bearer '.$userToken)
            ->getJson("{$this->baseUrl}/{$endpoint}")
            ->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }
});

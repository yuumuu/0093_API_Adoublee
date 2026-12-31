<?php

use App\Models\Analysis;
use App\Models\AuditLog;
use App\Models\Config;
use App\Models\Report;
use App\Models\ReportGroup;
use App\Models\Share;
use App\Models\Source;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Storage;

it('seeds rich 45-day demo data idempotently across repeated DatabaseSeeder runs', function () {
    Storage::fake('private');

    $this->seed(DatabaseSeeder::class);

    $countsFirstRun = [
        'users' => User::count(),
        'sources' => Source::count(),
        'configs' => Config::count(),
        'analyses' => Analysis::count(),
        'reports' => Report::count(),
        'report_groups' => ReportGroup::count(),
        'shares' => Share::count(),
        'audit_logs' => AuditLog::count(),
    ];

    expect($countsFirstRun['users'])->toBe(8)
        ->and($countsFirstRun['sources'])->toBe(16)
        ->and($countsFirstRun['configs'])->toBe(10)
        ->and($countsFirstRun['analyses'])->toBe(36)
        ->and($countsFirstRun['reports'])->toBe(29)
        ->and($countsFirstRun['report_groups'])->toBe(85)
        ->and($countsFirstRun['shares'])->toBe(10)
        ->and($countsFirstRun['audit_logs'])->toBe(28);

    // Ensure all 7 recent days have analyses for daily chart & sparklines
    $recentDays = Analysis::where('created_at', '>=', now()->subDays(6)->startOfDay())
        ->get(['created_at'])
        ->map(fn ($a) => $a->created_at?->format('Y-m-d'))
        ->unique();

    expect($recentDays->count())->toBe(7);

    // Run a second time to verify strict idempotency
    $this->seed(DatabaseSeeder::class);

    expect(User::count())->toBe($countsFirstRun['users'])
        ->and(Source::count())->toBe($countsFirstRun['sources'])
        ->and(Config::count())->toBe($countsFirstRun['configs'])
        ->and(Analysis::count())->toBe($countsFirstRun['analyses'])
        ->and(Report::count())->toBe($countsFirstRun['reports'])
        ->and(ReportGroup::count())->toBe($countsFirstRun['report_groups'])
        ->and(Share::count())->toBe($countsFirstRun['shares'])
        ->and(AuditLog::count())->toBe($countsFirstRun['audit_logs']);

    $pelanggan = Source::where('name', 'Pelanggan Q4 2026')->firstOrFail();
    Storage::disk('private')->assertExists($pelanggan->storage_path);
});

it('allows demo accounts to authenticate and guests to access demo public share endpoints', function () {
    Storage::fake('private');
    $this->seed(DatabaseSeeder::class);

    $adminEmail = (string) config('adoublee.admin_email', 'admin@adoublee.test');
    $adminPassword = (string) config('adoublee.admin_password', 'password');

    $this->postJson('/api/v1/auth/login', [
        'email' => $adminEmail,
        'password' => $adminPassword,
    ])->assertStatus(200)->assertJsonStructure(['access_token', 'refresh_token']);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'rina@adoublee.test',
        'password' => 'password',
    ])->assertStatus(200)->assertJsonStructure(['access_token', 'refresh_token']);

    $this->postJson('/api/v1/auth/login', [
        'email' => 'siti@adoublee.test',
        'password' => 'password',
    ])->assertStatus(401)->assertJsonPath('code', 'AUTH_FAILED');

    $token = DemoSeeder::DEMO_PUBLIC_SHARE_TOKEN;

    $this->getJson("/api/v1/public/shares/{$token}")
        ->assertStatus(200)
        ->assertJsonPath('ai_generated', true)
        ->assertJsonPath('duplicate_group_count', 6);

    $this->getJson("/api/v1/public/shares/{$token}/groups?per_page=2")
        ->assertStatus(200)
        ->assertJsonCount(2, 'data');

    $this->getJson('/api/v1/public/shares/'.DemoSeeder::DEMO_EXPIRED_SHARE_TOKEN)
        ->assertStatus(404)
        ->assertJsonPath('code', 'SHARE_NOT_AVAILABLE');

    $this->getJson('/api/v1/public/shares/'.DemoSeeder::DEMO_REVOKED_SHARE_TOKEN)
        ->assertStatus(404)
        ->assertJsonPath('code', 'SHARE_NOT_AVAILABLE');
});

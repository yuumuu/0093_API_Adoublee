<?php

use App\Contracts\AiSummarizer;
use App\Jobs\DetectDuplicates;
use App\Jobs\SummarizeReport;
use App\Models\Analysis;
use App\Models\Config;
use App\Models\Report;
use App\Models\ReportGroup;
use App\Models\Share;
use App\Models\Source;
use App\Models\User;
use App\Services\Ai\OpenAiSummarizer;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;

it('returns 200 OK on GET /api/v1 root endpoint', function () {
    $this->getJson('/api/v1')
        ->assertStatus(200)
        ->assertJson([
            'name' => 'Adoublee API',
            'version' => 'v1',
            'status' => 'ok',
        ]);
});

it('binds OpenAiSummarizer with Gemini defaults when AI_PROVIDER=gemini', function () {
    config([
        'adoublee.ai_provider' => 'gemini',
        'adoublee.ai_base_url' => 'https://api.openai.com/v1',
        'adoublee.ai_model' => 'gpt-4o-mini',
    ]);

    $summarizer = app(AiSummarizer::class);
    expect($summarizer)->toBeInstanceOf(OpenAiSummarizer::class);

    $ref = new ReflectionClass($summarizer);
    $baseUrlProp = $ref->getProperty('baseUrl');
    $modelProp = $ref->getProperty('model');

    expect($baseUrlProp->getValue($summarizer))->toBe('https://generativelanguage.googleapis.com/v1beta/openai');
    expect($modelProp->getValue($summarizer))->toBe('gemini-2.5-flash');
});

it('renders all authenticated Adoublee Livewire SFC pages', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $analysis = Analysis::factory()->create(['user_id' => $user->id]);
    $report = Report::factory()->create(['user_id' => $user->id, 'analysis_id' => $analysis->id]);

    $this->actingAs($user);

    $this->get(route('dashboard'))->assertStatus(200);
    $this->get(route('sources.index'))->assertStatus(200);
    $this->get(route('configs.index'))->assertStatus(200);
    $this->get(route('analyses.index'))->assertStatus(200);
    $this->get(route('analyses.show', $analysis))->assertStatus(200);
    $this->get(route('reports.index'))->assertStatus(200);
    $this->get(route('reports.show', $report))->assertStatus(200);
    $this->get(route('shares.index'))->assertStatus(200);
});

it('returns 404 when user views another user analysis or report page', function () {
    $owner = User::factory()->create(['email_verified_at' => now()]);
    $other = User::factory()->create(['email_verified_at' => now()]);

    $analysis = Analysis::factory()->create(['user_id' => $owner->id]);
    $report = Report::factory()->create(['user_id' => $owner->id, 'analysis_id' => $analysis->id]);

    $this->actingAs($other);

    $this->get(route('analyses.show', $analysis))->assertStatus(404);
    $this->get(route('reports.show', $report))->assertStatus(404);
});

it('renders public share page for active token and 404 for invalid token', function () {
    $plain = Str::random(48);
    $report = Report::factory()->create(['title' => 'Laporan Publik UI']);
    Share::factory()->create([
        'user_id' => $report->user_id,
        'report_id' => $report->id,
        'token_hash' => hash('sha256', $plain),
        'expires_at' => now()->addDays(7),
        'revoked_at' => null,
    ]);

    $this->get(route('public.share', ['token' => $plain]))
        ->assertStatus(200)
        ->assertSee('Laporan Publik UI');

    $this->get(route('public.share', ['token' => 'invalid-token']))
        ->assertStatus(404);
});

it('restricts admin UI pages to admin role', function () {
    $user = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);

    $this->actingAs($user);
    $this->get(route('admin.users'))->assertStatus(403);
    $this->get(route('admin.resources'))->assertStatus(403);
    $this->get(route('admin.audit-logs'))->assertStatus(403);

    $this->actingAs($admin);
    $this->get(route('admin.users'))->assertStatus(200);
    $this->get(route('admin.resources'))->assertStatus(200);
    $this->get(route('admin.audit-logs'))->assertStatus(200);
});

it('exposes split ai_status fields on analyses index and show pages', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $retryAt = now()->addHours(2);
    $analysis = Analysis::factory()->create([
        'user_id' => $user->id,
        'status' => 'done',
        'ai_status' => 'quota_exceeded',
        'ai_error' => 'Batas permintaan AI tercapai.',
        'ai_retry_after_at' => $retryAt,
    ]);

    $this->actingAs($user);

    $this->get(route('analyses.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Analyses/Index')
            ->has('analyses.data', 1)
            ->where('analyses.data.0.status', 'done')
            ->where('analyses.data.0.ai_status', 'quota_exceeded')
            ->where('analyses.data.0.ai_error', 'Batas permintaan AI tercapai.')
            ->where('aiQuota.limit', (int) config('adoublee.ai_requests_per_user_per_day', 10))
        );

    $this->get(route('analyses.show', $analysis))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Analyses/Show')
            ->where('analysis.status', 'done')
            ->where('analysis.ai_status', 'quota_exceeded')
            ->where('analysis.ai_error', 'Batas permintaan AI tercapai.')
        );
});

it('retries failed AI summary and handles 429 quota exceeded gracefully', function () {
    Bus::fake();

    $user = User::factory()->create(['email_verified_at' => now()]);
    $analysis = Analysis::factory()->create([
        'user_id' => $user->id,
        'status' => 'done',
        'ai_status' => 'failed',
        'ai_error' => 'Timeout AI.',
    ]);

    $this->actingAs($user);

    $this->post(route('analyses.retry', $analysis))
        ->assertRedirect()
        ->assertSessionHas('success', 'Ringkasan AI diantrekan ulang.');

    Bus::assertDispatched(SummarizeReport::class, fn ($job) => $job->analysisId === $analysis->id);

    // Simulasikan kuota AI harian WIB penuh
    $analysis->update(['ai_status' => 'quota_exceeded']);
    $tz = (string) config('adoublee.ai_quota_timezone', 'Asia/Jakarta');
    $dayKey = 'adoublee.ai_quota:user:'.$user->id.':'.CarbonImmutable::now($tz)->format('Y-m-d');
    Cache::put($dayKey, (int) config('adoublee.ai_requests_per_user_per_day', 10), now()->addHour());

    $this->post(route('analyses.retry', $analysis))
        ->assertRedirect()
        ->assertSessionHas('error');
});

it('updates analysis label and enforces ai_consent when changing config', function () {
    Bus::fake();

    $user = User::factory()->create(['email_verified_at' => now()]);
    $configA = Config::factory()->create(['user_id' => $user->id]);
    $configB = Config::factory()->create(['user_id' => $user->id]);
    $analysis = Analysis::factory()->create([
        'user_id' => $user->id,
        'config_id' => $configA->id,
        'label' => 'Label Lama',
        'status' => 'done',
        'ai_status' => 'ok',
    ]);

    $this->actingAs($user);

    // Ubah label saja berhasil tanpa re-consent
    $this->patch(route('analyses.update', $analysis), [
        'label' => 'Label Baru',
        'config_id' => $configA->id,
    ])->assertRedirect()->assertSessionHas('success');

    expect($analysis->fresh()->label)->toBe('Label Baru');

    // Ganti config tanpa ai_consent ditolak dengan validation error
    $this->patch(route('analyses.update', $analysis), [
        'label' => 'Label Baru',
        'config_id' => $configB->id,
        'ai_consent' => false,
    ])->assertSessionHasErrors('ai_consent');

    // Ganti config dengan ai_consent diterima dan mengantrekan DetectDuplicates
    $this->patch(route('analyses.update', $analysis), [
        'label' => 'Label Baru',
        'config_id' => $configB->id,
        'ai_consent' => true,
    ])->assertRedirect()->assertSessionHas('success');

    Bus::assertDispatched(DetectDuplicates::class, fn ($job) => $job->analysisId === $analysis->id);
});

it('paginates public share groups with cursor and caps per_page to 50', function () {
    $plain = Str::random(48);
    $report = Report::factory()->create([
        'title' => 'Laporan Publik Paginated',
        'summary' => 'Ringkasan AI singkat.',
        'duplicate_group_count' => 3,
        'affected_row_count' => 6,
    ]);
    ReportGroup::factory()->count(3)->create(['report_id' => $report->id]);
    Share::factory()->create([
        'user_id' => $report->user_id,
        'report_id' => $report->id,
        'token_hash' => hash('sha256', $plain),
        'expires_at' => now()->addDays(7),
        'revoked_at' => null,
    ]);

    $this->get(route('public.share', ['token' => $plain, 'per_page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Public/Share')
            ->where('share.ai_generated', true)
            ->where('share.duplicate_group_count', 3)
            ->where('share.affected_row_count', 6)
            ->where('groups.per_page', 2)
            ->has('groups.data', 2)
            ->where('groups.has_more', true)
            ->whereType('groups.next_cursor', 'string')
        );

    $this->get(route('public.share', ['token' => $plain, 'per_page' => 999]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('groups.per_page', 50)
        );
});

it('extends share expiry via PATCH /shares/{share}', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    $report = Report::factory()->create(['user_id' => $user->id]);
    $share = Share::factory()->create([
        'user_id' => $user->id,
        'report_id' => $report->id,
        'expires_at' => now()->addDay(),
        'revoked_at' => null,
    ]);

    $this->actingAs($user);

    $this->patch(route('shares.update', $share), [
        'expires_in_days' => 30,
    ])->assertRedirect()->assertSessionHas('success');

    expect($share->fresh()->expires_at->greaterThan(now()->addDays(28)))->toBeTrue();
});

it('blocks account deletion when user has queued or processing analyses', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);
    Analysis::factory()->create([
        'user_id' => $user->id,
        'status' => 'processing',
    ]);

    $this->actingAs($user);

    Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser')
        ->assertHasErrors('password');

    expect($user->fresh())->not->toBeNull();
});

it('renders custom Adoublee welcome, auth, and appearance settings pages', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Welcome'));

    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/Login'));

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/Register'));

    $user = User::factory()->create(['email_verified_at' => now()]);
    $this->actingAs($user)
        ->get(route('appearance.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Settings/Appearance')
            ->where('pageHeading', 'Tampilan Ruang Kerja')
            ->where('paletteLabel', 'Sistem Warna Adoublee (60-30-10)')
        );
});

it('serves profile, security, and appearance settings via Inertia Vue pages', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Settings/Profile'));

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => 'Nama Diperbarui',
            'email' => $user->email,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($user->fresh()->name)->toBe('Nama Diperbarui');

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Settings/Security')
            ->where('sectionLabels.password', 'Update password')
        );

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->put(route('settings.password.update'), [
            'current_password' => 'password',
            'password' => 'new-secure-pass-123',
            'password_confirmation' => 'new-secure-pass-123',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    // Blokir hapus akun bila masih ada analisis aktif
    Analysis::factory()->create([
        'user_id' => $user->id,
        'status' => 'queued',
    ]);

    $this->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'new-secure-pass-123',
        ])
        ->assertSessionHasErrors('password');

    expect($user->fresh())->not->toBeNull();
});

it('shows cross-user data with owner info for admin while scoping regular users to own data', function () {
    $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    $userA = User::factory()->create(['role' => 'user', 'email' => 'alice@example.test', 'email_verified_at' => now()]);
    $userB = User::factory()->create(['role' => 'user', 'email' => 'bob@example.test', 'email_verified_at' => now()]);

    $sourceA = Source::factory()->create(['user_id' => $userA->id, 'name' => 'Source Alice']);
    $sourceB = Source::factory()->create(['user_id' => $userB->id, 'name' => 'Source Bob']);
    $configA = Config::factory()->create(['user_id' => $userA->id, 'name' => 'Config Alice']);
    $configB = Config::factory()->create(['user_id' => $userB->id, 'name' => 'Config Bob']);
    $analysisA = Analysis::factory()->create(['user_id' => $userA->id, 'source_id' => $sourceA->id, 'config_id' => $configA->id, 'label' => 'Analysis Alice']);
    $analysisB = Analysis::factory()->create(['user_id' => $userB->id, 'source_id' => $sourceB->id, 'config_id' => $configB->id, 'label' => 'Analysis Bob']);
    $reportA = Report::factory()->create(['user_id' => $userA->id, 'analysis_id' => $analysisA->id, 'title' => 'Report Alice']);
    $reportB = Report::factory()->create(['user_id' => $userB->id, 'analysis_id' => $analysisB->id, 'title' => 'Report Bob']);
    Share::factory()->create(['user_id' => $userA->id, 'report_id' => $reportA->id]);
    Share::factory()->create(['user_id' => $userB->id, 'report_id' => $reportB->id]);

    // Admin melihat seluruh data lintas pengguna beserta info user.email
    $this->actingAs($admin);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.sources_count', 2)
            ->where('summary.configs_count', 2)
            ->where('summary.analyses_count', 2)
            ->where('summary.reports_count', 2)
            ->where('summary.ai_quota.scope', 'global')
            ->has('summary.recent_analyses', 2)
        );

    $this->get(route('sources.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summaryStats.total', 2)
            ->has('sources.data', 2)
            ->where('sources.data.0.user.email', fn ($email) => in_array($email, ['alice@example.test', 'bob@example.test'], true))
        );

    $this->get(route('configs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summaryStats.total', 2)
            ->has('configs.data', 2)
            ->where('configs.data.0.user.email', fn ($email) => in_array($email, ['alice@example.test', 'bob@example.test'], true))
        );

    $this->get(route('analyses.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summaryStats.total', 2)
            ->where('aiQuota.scope', 'global')
            ->has('analyses.data', 2)
            ->where('analyses.data.0.user.email', fn ($email) => in_array($email, ['alice@example.test', 'bob@example.test'], true))
        );

    $this->get(route('reports.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summaryStats.total', 2)
            ->has('reports.data', 2)
            ->where('reports.data.0.user.email', fn ($email) => in_array($email, ['alice@example.test', 'bob@example.test'], true))
        );

    $this->get(route('shares.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summaryStats.total', 2)
            ->has('shares.data', 2)
            ->where('shares.data.0.user.email', fn ($email) => in_array($email, ['alice@example.test', 'bob@example.test'], true))
        );

    // User biasa tetap hanya melihat data miliknya sendiri
    $this->actingAs($userA);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.sources_count', 1)
            ->where('summary.configs_count', 1)
            ->where('summary.analyses_count', 1)
            ->where('summary.reports_count', 1)
            ->where('summary.ai_quota.scope', 'user')
        );

    $this->get(route('sources.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summaryStats.total', 1)
            ->where('sources.data.0.name', 'Source Alice')
            ->where('sources.data.0.user', null)
        );

    $this->get(route('configs.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summaryStats.total', 1)
            ->where('configs.data.0.name', 'Config Alice')
            ->where('configs.data.0.user', null)
        );

    $this->get(route('analyses.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summaryStats.total', 1)
            ->where('aiQuota.scope', 'user')
            ->where('analyses.data.0.label', 'Analysis Alice')
            ->where('analyses.data.0.user', null)
        );

    $this->get(route('reports.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summaryStats.total', 1)
            ->where('reports.data.0.title', 'Report Alice')
            ->where('reports.data.0.user', null)
        );

    $this->get(route('shares.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('summaryStats.total', 1)
            ->where('shares.data.0.user', null)
        );
});

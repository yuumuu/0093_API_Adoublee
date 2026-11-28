<?php

use App\Contracts\AiSummarizer;
use App\Models\Analysis;
use App\Models\Report;
use App\Models\Share;
use App\Models\User;
use App\Services\Ai\OpenAiSummarizer;
use Illuminate\Support\Str;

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

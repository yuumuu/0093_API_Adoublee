<?php

use App\Contracts\AiSummarizer;
use App\Jobs\DetectDuplicates;
use App\Jobs\SummarizeReport;
use App\Models\Analysis;
use App\Models\Config;
use App\Models\Report;
use App\Models\Source;
use App\Models\User;
use App\Services\Ai\FakeAiSummarizer;
use App\Services\AnalysisService;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->baseUrl = '/api/v1';
    Storage::fake('private');
});

it('dispatches DetectDuplicates job when creating an analysis', function () {
    Queue::fake();

    $user = User::factory()->create();
    $source = Source::factory()->create(['user_id' => $user->id]);
    $config = Config::factory()->create(['user_id' => $user->id]);

    $response = $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->postJson("{$this->baseUrl}/analyses", [
            'source_id' => $source->id,
            'config_id' => $config->id,
            'ai_consent' => true,
        ]);

    $response->assertStatus(202)
        ->assertJsonPath('status', 'queued')
        ->assertJsonPath('ai_status', 'pending');

    Queue::assertPushed(DetectDuplicates::class);
});

it('groups duplicates accurately with trim and lowercase normalization', function () {
    $user = User::factory()->create();
    $csv = "email,name\n  Alice@Example.com ,Alice 1\nalice@example.com,Alice 2\nbob@example.com,Bob\n";
    Storage::disk('private')->put('sources/test.csv', $csv);

    $source = Source::factory()->create([
        'user_id' => $user->id,
        'type' => 'file',
        'storage_path' => 'sources/test.csv',
        'columns' => ['email', 'name'],
        'row_count' => 3,
    ]);

    $config = Config::factory()->create([
        'user_id' => $user->id,
        'key_columns' => ['email'],
        'normalize_case' => true,
        'normalize_trim' => true,
    ]);

    $analysis = Analysis::factory()->create([
        'user_id' => $user->id,
        'source_id' => $source->id,
        'config_id' => $config->id,
        'status' => 'queued',
    ]);

    app(AnalysisService::class)->process($analysis);

    $analysis->refresh();
    expect($analysis->status)->toBe('done');

    $report = Report::where('analysis_id', $analysis->id)->first();
    expect($report)->not->toBeNull();
    expect($report->duplicate_group_count)->toBe(1);
    expect($report->affected_row_count)->toBe(2);
    expect($report->groups()->first()->row_numbers)->toBe([1, 2]);
});

it('enforces daily AI quota without calling AI after limit', function () {
    config(['adoublee.ai_requests_per_user_per_day' => 2]);

    $user = User::factory()->create();
    Storage::disk('private')->put('sources/quota.csv', "email\na@b.com\na@b.com\n");
    $source = Source::factory()->create(['user_id' => $user->id, 'type' => 'file', 'storage_path' => 'sources/quota.csv']);
    $config = Config::factory()->create(['user_id' => $user->id, 'key_columns' => ['email']]);

    $service = app(AnalysisService::class);

    for ($i = 1; $i <= 3; $i++) {
        $analysis = Analysis::factory()->create([
            'user_id' => $user->id,
            'source_id' => $source->id,
            'config_id' => $config->id,
            'status' => 'queued',
        ]);
        $service->process($analysis);
        $analysis->refresh();

        $report = Report::where('analysis_id', $analysis->id)->first();
        if ($i <= 2) {
            expect($report->summary)->not->toBeNull();
        } else {
            expect($report->summary)->toBeNull();
            expect($analysis->error_message)->toContain('Batas permintaan AI');
        }
    }
});

it('marks analysis done even if AI summarizer throws', function () {
    $fake = new FakeAiSummarizer;
    $fake->shouldThrow = true;
    app()->instance(AiSummarizer::class, $fake);

    $user = User::factory()->create();
    Storage::disk('private')->put('sources/aifail.csv', "email\na@b.com\na@b.com\n");
    $source = Source::factory()->create(['user_id' => $user->id, 'type' => 'file', 'storage_path' => 'sources/aifail.csv']);
    $config = Config::factory()->create(['user_id' => $user->id, 'key_columns' => ['email']]);

    $analysis = Analysis::factory()->create([
        'user_id' => $user->id,
        'source_id' => $source->id,
        'config_id' => $config->id,
        'status' => 'queued',
    ]);

    app(AnalysisService::class)->process($analysis);

    expect($analysis->fresh()->status)->toBe('done');
});

it('returns 409 on retry when not failed, 409 on update when processing, and 404 for other user', function () {
    Queue::fake();
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $source = Source::factory()->create(['user_id' => $owner->id]);
    $config = Config::factory()->create(['user_id' => $owner->id]);

    $done = Analysis::factory()->create(['user_id' => $owner->id, 'source_id' => $source->id, 'config_id' => $config->id, 'status' => 'done']);
    $processing = Analysis::factory()->create(['user_id' => $owner->id, 'source_id' => $source->id, 'config_id' => $config->id, 'status' => 'processing']);
    $failed = Analysis::factory()->create(['user_id' => $owner->id, 'source_id' => $source->id, 'config_id' => $config->id, 'status' => 'failed']);

    $token = jwtFor($owner);

    $this->withHeader('Authorization', 'Bearer '.$token)->postJson("{$this->baseUrl}/analyses/{$done->id}/retry")->assertStatus(409);
    $this->withHeader('Authorization', 'Bearer '.$token)->patchJson("{$this->baseUrl}/analyses/{$processing->id}", ['label' => 'X'])->assertStatus(409);
    $this->withHeader('Authorization', 'Bearer '.$token)->postJson("{$this->baseUrl}/analyses/{$failed->id}/retry")->assertStatus(202);

    $this->withHeader('Authorization', 'Bearer '.jwtFor($other))->getJson("{$this->baseUrl}/analyses/{$done->id}")->assertStatus(404);
});

it('preserves composite key_value for multi-column duplicate detection', function () {
    $user = User::factory()->create();
    $csv = "email,phone,name\nAlice@Example.com,08123,Alice 1\n  alice@example.com ,08123,Alice 2\nalice@example.com,08999,Alice 3\n";
    Storage::disk('private')->put('sources/composite.csv', $csv);

    $source = Source::factory()->create([
        'user_id' => $user->id,
        'type' => 'file',
        'storage_path' => 'sources/composite.csv',
        'columns' => ['email', 'phone', 'name'],
        'row_count' => 3,
    ]);

    $config = Config::factory()->create([
        'user_id' => $user->id,
        'key_columns' => ['email', 'phone'],
        'normalize_case' => true,
        'normalize_trim' => true,
    ]);

    $analysis = Analysis::factory()->create([
        'user_id' => $user->id,
        'source_id' => $source->id,
        'config_id' => $config->id,
        'status' => 'queued',
    ]);

    app(AnalysisService::class)->process($analysis);

    $report = Report::where('analysis_id', $analysis->id)->first();
    expect($report)->not->toBeNull();
    expect($report->duplicate_group_count)->toBe(1);
    expect($report->affected_row_count)->toBe(2);
    expect($report->groups()->first()->key_value)->toBe('Alice@Example.com | 08123');
});

it('stores custom label and requeues analysis when config_id changes', function () {
    Queue::fake();

    $user = User::factory()->create();
    $source = Source::factory()->create(['user_id' => $user->id]);
    $configA = Config::factory()->create(['user_id' => $user->id]);
    $configB = Config::factory()->create(['user_id' => $user->id]);
    $token = jwtFor($user);

    $create = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/analyses", [
            'source_id' => $source->id,
            'config_id' => $configA->id,
            'label' => 'Audit Pelanggan Q4',
            'ai_consent' => true,
        ]);

    $create->assertStatus(202)
        ->assertJsonPath('label', 'Audit Pelanggan Q4');

    $analysisId = $create->json('id');
    Analysis::whereKey($analysisId)->update(['status' => 'done']);

    Queue::assertPushed(DetectDuplicates::class, 1);

    // Changing config_id without ai_consent must return 422 AI_CONSENT_REQUIRED
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->patchJson("{$this->baseUrl}/analyses/{$analysisId}", [
            'config_id' => $configB->id,
        ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'AI_CONSENT_REQUIRED');

    $this->withHeader('Authorization', 'Bearer '.$token)
        ->patchJson("{$this->baseUrl}/analyses/{$analysisId}", [
            'config_id' => $configB->id,
            'ai_consent' => true,
        ])
        ->assertStatus(200)
        ->assertJsonPath('data.config_id', $configB->id)
        ->assertJsonPath('data.status', 'queued')
        ->assertJsonPath('data.ai_status', 'pending');

    Queue::assertPushed(DetectDuplicates::class, 2);
});

it('separates DetectDuplicates and SummarizeReport and exposes ai_generated flag', function () {
    Queue::fake();

    $user = User::factory()->create();
    Storage::disk('private')->put('sources/split.csv', "email\na@b.com\na@b.com\n");
    $source = Source::factory()->create(['user_id' => $user->id, 'type' => 'file', 'storage_path' => 'sources/split.csv']);
    $config = Config::factory()->create(['user_id' => $user->id, 'key_columns' => ['email']]);

    $analysis = Analysis::factory()->create([
        'user_id' => $user->id,
        'source_id' => $source->id,
        'config_id' => $config->id,
        'status' => 'queued',
        'ai_status' => 'pending',
    ]);

    $service = app(AnalysisService::class);
    $service->detectDuplicates($analysis, dispatchSummary: true);

    Queue::assertPushed(SummarizeReport::class, 1);

    $report = Report::where('analysis_id', $analysis->id)->first();
    expect($analysis->fresh()->status)->toBe('done')
        ->and($analysis->fresh()->ai_status)->toBe('pending')
        ->and($report)->not->toBeNull()
        ->and($report->summary)->toBeNull();

    $service->summarizeReport($analysis->fresh());

    $analysis->refresh();
    $report->refresh();
    expect($analysis->ai_status)->toBe('ok')
        ->and($report->summary)->not->toBeNull();

    $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->getJson("{$this->baseUrl}/reports/{$report->id}")
        ->assertStatus(200)
        ->assertJsonPath('data.ai_generated', true);
});

it('records quota_exceeded in worker and returns 429 AI_QUOTA_EXCEEDED on retry', function () {
    Queue::fake();
    config([
        'adoublee.ai_requests_per_user_per_day' => 1,
        'adoublee.ai_requests_global_per_day' => 200,
        'adoublee.ai_requests_per_minute' => 8,
    ]);

    $user = User::factory()->create();
    Storage::disk('private')->put('sources/aiq.csv', "email\na@b.com\na@b.com\n");
    $source = Source::factory()->create(['user_id' => $user->id, 'type' => 'file', 'storage_path' => 'sources/aiq.csv']);
    $config = Config::factory()->create(['user_id' => $user->id, 'key_columns' => ['email']]);

    $service = app(AnalysisService::class);

    $first = Analysis::factory()->create(['user_id' => $user->id, 'source_id' => $source->id, 'config_id' => $config->id, 'status' => 'queued']);
    $service->process($first);
    expect($first->fresh()->ai_status)->toBe('ok');

    $second = Analysis::factory()->create(['user_id' => $user->id, 'source_id' => $source->id, 'config_id' => $config->id, 'status' => 'queued']);
    $service->process($second);
    $second->refresh();
    expect($second->status)->toBe('done')
        ->and($second->ai_status)->toBe('quota_exceeded')
        ->and($second->ai_retry_after_at)->not->toBeNull();

    $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->postJson("{$this->baseUrl}/analyses/{$second->id}/retry")
        ->assertStatus(429)
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('code', 'AI_QUOTA_EXCEEDED')
        ->assertJsonStructure(['retry_after']);
});

it('retries AI summary only without asking for ai_consent when ai_status is failed', function () {
    Queue::fake();

    $user = User::factory()->create();
    $source = Source::factory()->create(['user_id' => $user->id]);
    $config = Config::factory()->create(['user_id' => $user->id]);
    $analysis = Analysis::factory()->create([
        'user_id' => $user->id,
        'source_id' => $source->id,
        'config_id' => $config->id,
        'status' => 'done',
        'ai_status' => 'failed',
        'ai_error' => 'Temporary failure',
    ]);

    $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->postJson("{$this->baseUrl}/analyses/{$analysis->id}/retry")
        ->assertStatus(202)
        ->assertJsonPath('ai_status', 'pending');

    Queue::assertPushed(SummarizeReport::class, 1);
});

it('stores optional analysis context and returns it in resource', function () {
    Queue::fake();

    $user = User::factory()->create();
    $source = Source::factory()->create(['user_id' => $user->id]);
    $config = Config::factory()->create(['user_id' => $user->id]);
    $token = jwtFor($user);

    $response = $this->withHeader('Authorization', 'Bearer '.$token)
        ->postJson("{$this->baseUrl}/analyses", [
            'source_id' => $source->id,
            'config_id' => $config->id,
            'context' => 'Cari ide proyek mahasiswa yang topiknya mirip.',
            'ai_consent' => true,
        ]);

    $response->assertStatus(202)
        ->assertJsonPath('context', 'Cari ide proyek mahasiswa yang topiknya mirip.');

    $analysisId = $response->json('id');
    $this->withHeader('Authorization', 'Bearer '.$token)
        ->getJson("{$this->baseUrl}/analyses/{$analysisId}")
        ->assertStatus(200)
        ->assertJsonPath('data.context', 'Cari ide proyek mahasiswa yang topiknya mirip.');
});

it('detects near-duplicate candidates and persists AI-verified similar groups while ignoring hallucinated row numbers', function () {
    $fake = new FakeAiSummarizer;
    $fake->result = [
        'summary' => 'Ditemukan 1 duplikat persis dan 1 kelompok mirip.',
        'verified_groups' => [
            [
                'label' => 'Aplikasi Penitipan & Grooming Kucing',
                'row_numbers' => [3, 4, 999],
                'reason' => 'Kedua proyek sama-sama mengelola penitipan dan grooming kucing.',
            ],
        ],
        'model' => 'fake-hybrid-model',
        'error' => null,
    ];
    app()->instance(AiSummarizer::class, $fake);

    $user = User::factory()->create();
    $csv = implode("\n", [
        'judul,deskripsi',
        'UMYFind,Pelaporan barang hilang kampus',
        'UMYFind,Pelaporan barang hilang kampus',
        'Pawcare,Aplikasi penitipan grooming kucing peliharaan',
        'MeowCare,Aplikasi penitipan grooming kucing rumahan',
        'TaniCatat,Pencatatan panen jagung petani desa',
    ])."\n";
    Storage::disk('private')->put('sources/hybrid.csv', $csv);

    $source = Source::factory()->create([
        'user_id' => $user->id,
        'type' => 'file',
        'storage_path' => 'sources/hybrid.csv',
        'columns' => ['judul', 'deskripsi'],
        'row_count' => 5,
    ]);

    $config = Config::factory()->create([
        'user_id' => $user->id,
        'key_columns' => ['judul', 'deskripsi'],
        'normalize_case' => true,
        'normalize_trim' => true,
    ]);

    $analysis = Analysis::factory()->create([
        'user_id' => $user->id,
        'source_id' => $source->id,
        'config_id' => $config->id,
        'context' => 'Cek ide proyek yang mirip',
        'status' => 'queued',
    ]);

    app(AnalysisService::class)->process($analysis);

    $report = Report::where('analysis_id', $analysis->id)->firstOrFail();
    expect($report->duplicate_group_count)->toBe(2)
        ->and($report->affected_row_count)->toBe(4);

    $groups = $report->groups()->orderBy('id')->get();
    expect($groups)->toHaveCount(2);
    expect($groups[0]->match_type)->toBe('exact')
        ->and($groups[0]->row_numbers)->toBe([1, 2]);
    expect($groups[1]->match_type)->toBe('ai_similar')
        ->and($groups[1]->row_numbers)->toBe([3, 4])
        ->and($groups[1]->reason)->toContain('grooming kucing');

    $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->getJson("{$this->baseUrl}/reports/{$report->id}/groups")
        ->assertStatus(200)
        ->assertJsonPath('data.0.match_type', 'exact')
        ->assertJsonPath('data.1.match_type', 'ai_similar')
        ->assertJsonPath('data.1.row_numbers', [3, 4])
        ->assertJsonPath('data.1.reason', 'Kedua proyek sama-sama mengelola penitipan dan grooming kucing.');
});

it('replaces previous ai_similar groups idempotently on retry', function () {
    $fake = new FakeAiSummarizer;
    $fake->result = [
        'summary' => 'Ringkasan percobaan.',
        'verified_groups' => [
            [
                'label' => 'Aplikasi Penitipan & Grooming Kucing',
                'row_numbers' => [1, 2],
                'reason' => 'Sama-sama penitipan dan grooming kucing.',
            ],
        ],
        'model' => 'fake-hybrid-model',
        'error' => null,
    ];
    app()->instance(AiSummarizer::class, $fake);

    $user = User::factory()->create();
    $csv = implode("\n", [
        'judul,deskripsi',
        'Pawcare,Aplikasi penitipan grooming kucing peliharaan',
        'MeowCare,Aplikasi penitipan grooming kucing rumahan',
        'TaniCatat,Pencatatan panen jagung petani desa',
    ])."\n";
    Storage::disk('private')->put('sources/hybrid_retry.csv', $csv);

    $source = Source::factory()->create([
        'user_id' => $user->id,
        'type' => 'file',
        'storage_path' => 'sources/hybrid_retry.csv',
        'columns' => ['judul', 'deskripsi'],
        'row_count' => 3,
    ]);

    $config = Config::factory()->create([
        'user_id' => $user->id,
        'key_columns' => ['judul', 'deskripsi'],
        'normalize_case' => true,
        'normalize_trim' => true,
    ]);

    $analysis = Analysis::factory()->create([
        'user_id' => $user->id,
        'source_id' => $source->id,
        'config_id' => $config->id,
        'status' => 'queued',
    ]);

    $service = app(AnalysisService::class);
    $service->process($analysis);
    $service->summarizeReport($analysis->fresh());

    $report = Report::where('analysis_id', $analysis->id)->firstOrFail();
    expect($report->groups()->where('match_type', 'ai_similar')->count())->toBe(1)
        ->and($report->duplicate_group_count)->toBe(1)
        ->and($report->affected_row_count)->toBe(2);
});

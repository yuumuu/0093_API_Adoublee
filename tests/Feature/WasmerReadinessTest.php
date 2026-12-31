<?php

use App\Contracts\AiSummarizer;
use App\Models\Config;
use App\Models\Report;
use App\Models\Source;
use App\Models\User;
use App\Services\Ai\FakeAiSummarizer;
use App\Services\SourceService;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->baseUrl = '/api/v1';
    Storage::fake('private');
});

it('runs DetectDuplicates and SummarizeReport sequentially under sync queue and returns 202', function () {
    config(['queue.default' => 'sync']);
    app()->bind(AiSummarizer::class, fn () => new FakeAiSummarizer);

    $user = User::factory()->create();
    $csv = "email,name\n  Alice@Example.com ,Alice 1\nalice@example.com,Alice 2\nbob@example.com,Bob\n";
    Storage::disk('private')->put('sources/sync_test.csv', $csv);

    $source = Source::factory()->create([
        'user_id' => $user->id,
        'type' => 'file',
        'storage_path' => 'sources/sync_test.csv',
        'columns' => ['email', 'name'],
        'row_count' => 3,
        'status' => 'ready',
    ]);
    $config = Config::factory()->create([
        'user_id' => $user->id,
        'key_columns' => ['email'],
        'normalize_case' => true,
        'normalize_trim' => true,
    ]);

    $response = $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->postJson("{$this->baseUrl}/analyses", [
            'source_id' => $source->id,
            'config_id' => $config->id,
            'label' => 'Sync Ready Test',
            'ai_consent' => true,
        ]);

    $response->assertStatus(202)
        ->assertJsonPath('status', 'done')
        ->assertJsonPath('ai_status', 'ok');

    $analysisId = $response->json('id');
    $report = Report::where('analysis_id', $analysisId)->first();

    expect($report)->not->toBeNull()
        ->and($report->duplicate_group_count)->toBe(1)
        ->and($report->affected_row_count)->toBe(2)
        ->and($report->summary)->not->toBeNull()
        ->and($report->groups()->count())->toBe(1);
});

it('returns 202 with failed status instead of 500 when DetectDuplicates fails under sync queue', function () {
    config(['queue.default' => 'sync']);

    $user = User::factory()->create();
    $csv = "email,name\nalice@example.com,Alice\nbob@example.com,Bob\n";
    Storage::disk('private')->put('sources/sync_fail.csv', $csv);

    $source = Source::factory()->create([
        'user_id' => $user->id,
        'type' => 'file',
        'storage_path' => 'sources/sync_fail.csv',
        'columns' => ['email', 'name'],
        'row_count' => 2,
        'status' => 'ready',
    ]);
    $config = Config::factory()->create([
        'user_id' => $user->id,
        'key_columns' => ['kolom_tidak_ada'],
        'normalize_case' => true,
        'normalize_trim' => true,
    ]);

    $response = $this->withHeader('Authorization', 'Bearer '.jwtFor($user))
        ->postJson("{$this->baseUrl}/analyses", [
            'source_id' => $source->id,
            'config_id' => $config->id,
            'ai_consent' => true,
        ]);

    $response->assertStatus(202)
        ->assertJsonPath('status', 'failed');

    expect($response->json('error_message'))->toBeString()->not->toBe('');
});

it('falls back to sys_get_temp_dir when preferred temp directory is not writable', function () {
    $blockerFile = tempnam(sys_get_temp_dir(), 'adoublee_blocker_');
    expect($blockerFile)->not->toBeFalse();

    $tempPath = null;
    try {
        $service = app(SourceService::class);
        $tempPath = $service->writeTempFile("email,name\na@b.com,A\n", $blockerFile.'/nested');

        $expectedDir = rtrim((string) realpath(sys_get_temp_dir()), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $actualDir = rtrim((string) realpath(dirname($tempPath)), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

        expect($actualDir)->toBe($expectedDir)
            ->and(file_get_contents($tempPath))->toBe("email,name\na@b.com,A\n");
    } finally {
        if (is_string($tempPath) && is_file($tempPath)) {
            @unlink($tempPath);
        }
        if (is_string($blockerFile) && is_file($blockerFile)) {
            @unlink($blockerFile);
        }
    }
});

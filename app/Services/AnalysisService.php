<?php

namespace App\Services;

use App\Contracts\AiSummarizer;
use App\Http\Support\ApiProblem;
use App\Jobs\DetectDuplicates;
use App\Jobs\SummarizeReport;
use App\Models\Analysis;
use App\Models\Config;
use App\Models\Report;
use App\Models\ReportGroup;
use App\Models\Source;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AnalysisService
{
    public function index(User $user, array $filters): Builder
    {
        $query = Analysis::query()->visible();
        if (! $user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['source_id'])) {
            $query->where('source_id', $filters['source_id']);
        }
        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return $query->latest();
    }

    public function store(User $user, array $data): Analysis
    {
        $source = Source::where('user_id', $user->id)->findOrFail($data['source_id']);
        $config = Config::where('user_id', $user->id)->findOrFail($data['config_id']);

        $label = $data['label'] ?? null;
        if (! $label) {
            $label = $config->name;
        }

        return Analysis::create([
            'user_id' => $user->id,
            'source_id' => $source->id,
            'config_id' => $config->id,
            'label' => $label,
            'status' => 'queued',
            'ai_status' => 'pending',
            'ai_error' => null,
            'ai_retry_after_at' => null,
            'ai_consent_at' => now(),
        ]);
    }

    public function show(User $user, Analysis $analysis): Analysis
    {
        return $analysis;
    }

    /**
     * Perbarui label dan/atau config_id. Jika config_id berubah, status kembali
     * queued dan job dikirim ulang. Tolak jika status processing.
     */
    public function update(User $user, Analysis $analysis, array $data): Analysis
    {
        if ($analysis->status === 'processing') {
            throw new HttpResponseException(
                ApiProblem::respond(
                    409,
                    'Conflict',
                    'Analisis sedang diproses, tidak dapat diperbarui.',
                    code: 'CONFLICT',
                )
            );
        }

        $payload = [];
        if (isset($data['label'])) {
            $payload['label'] = $data['label'];
        }

        $configChanged = false;
        if (isset($data['config_id'])) {
            $configQuery = $user->isAdmin()
                ? Config::where('user_id', $analysis->user_id)
                : Config::where('user_id', $user->id);
            $config = $configQuery->findOrFail($data['config_id']);
            if ($analysis->config_id !== $config->id) {
                $payload['config_id'] = $config->id;
                $configChanged = true;
            }
        }

        if ($configChanged && ! $user->isAdmin()) {
            $consented = ! empty($data['ai_consent']) && filter_var($data['ai_consent'], FILTER_VALIDATE_BOOLEAN);
            if (! $consented) {
                throw new HttpResponseException(
                    ApiProblem::respond(
                        422,
                        'Unprocessable Entity',
                        'Persetujuan AI (ai_consent) wajib dikirim ulang saat mengubah konfigurasi.',
                        'https://adoublee.api/problems/ai-consent-required',
                        code: 'AI_CONSENT_REQUIRED',
                    )
                );
            }
        }

        $analysis->update($payload);

        if ($configChanged) {
            $analysis->update([
                'status' => 'queued',
                'ai_status' => 'pending',
                'ai_error' => null,
                'ai_retry_after_at' => null,
                'ai_consent_at' => now(),
                'error_message' => null,
                'started_at' => null,
                'finished_at' => null,
            ]);
            Bus::dispatch(new DetectDuplicates($analysis->id));
        }

        return $analysis->fresh();
    }

    /**
     * Hapus analisis beserta laporan dan tautannya. Tolak jika processing.
     */
    public function destroy(User $user, Analysis $analysis): void
    {
        if ($analysis->status === 'processing') {
            throw new HttpResponseException(
                ApiProblem::respond(
                    409,
                    'Conflict',
                    'Analisis sedang diproses, tidak dapat dihapus.',
                    code: 'CONFLICT',
                )
            );
        }

        $analysis->delete(); // cascade: report + groups via analysis_id unique cascade
    }

    /**
     * Uji coba ulang deteksi yang gagal atau ringkasan AI yang gagal / melewati kuota.
     */
    public function retry(User $user, Analysis $analysis): Analysis
    {
        if ($analysis->status === 'failed') {
            $analysis->update([
                'status' => 'queued',
                'ai_status' => 'pending',
                'ai_error' => null,
                'ai_retry_after_at' => null,
                'error_message' => null,
                'started_at' => null,
                'finished_at' => null,
            ]);

            Bus::dispatch(new DetectDuplicates($analysis->id));

            return $analysis->fresh();
        }

        if ($analysis->status === 'done' && in_array($analysis->ai_status, ['failed', 'quota_exceeded'], true)) {
            $quota = $this->checkAiQuotaStatus($analysis->user_id);
            if (! $quota['allowed']) {
                $analysis->update([
                    'ai_status' => 'quota_exceeded',
                    'ai_error' => $quota['reason'],
                    'ai_retry_after_at' => $quota['retry_after_at'],
                    'error_message' => $quota['reason'],
                ]);

                throw new HttpResponseException(
                    ApiProblem::respond(
                        429,
                        'Too Many Requests',
                        $quota['reason'],
                        'https://adoublee.api/problems/ai-quota-exceeded',
                        code: 'AI_QUOTA_EXCEEDED',
                        retryAfter: $quota['retry_after'],
                    )
                );
            }

            $analysis->update([
                'ai_status' => 'pending',
                'ai_error' => null,
                'ai_retry_after_at' => null,
                'error_message' => null,
            ]);

            Bus::dispatch(new SummarizeReport($analysis->id));

            return $analysis->fresh();
        }

        throw new HttpResponseException(
            ApiProblem::respond(
                409,
                'Conflict',
                'Hanya analisis gagal atau ringkasan AI gagal/kuota habis yang dapat diulang.',
                code: 'CONFLICT',
            )
        );
    }

    /**
     * Proses lengkap (wrapper kompatibilitas): deteksi duplikat lalu ringkasan AI.
     */
    public function process(Analysis $analysis): void
    {
        $this->detectDuplicates($analysis, dispatchSummary: false);

        $fresh = $analysis->fresh();
        if ($fresh && $fresh->status === 'done') {
            $this->summarizeReport($fresh);
        }
    }

    /**
     * Langkah deteksi duplikat (dipanggil oleh DetectDuplicates job).
     */
    public function detectDuplicates(Analysis $analysis, bool $dispatchSummary = true): void
    {
        $analysis->update([
            'status' => 'processing',
            'started_at' => now(),
        ]);

        $source = $analysis->source;
        $config = $analysis->config;

        if (! $source || ! $config) {
            $analysis->update([
                'status' => 'failed',
                'error_message' => 'Sumber atau konfigurasi tidak ditemukan.',
                'finished_at' => now(),
            ]);

            return;
        }

        try {
            $rows = $this->readRows($source);
        } catch (\Throwable $e) {
            $analysis->update([
                'status' => 'failed',
                'error_message' => 'Gagal membaca data: '.$e->getMessage(),
                'finished_at' => now(),
            ]);

            return;
        }

        $keyColumns = $config->key_columns ?? [];
        $normalizeCase = (bool) ($config->normalize_case ?? true);
        $normalizeTrim = (bool) ($config->normalize_trim ?? true);

        $groups = $this->groupDuplicates($rows, $keyColumns, $normalizeCase, $normalizeTrim);

        $duplicateGroups = array_filter($groups, fn ($g) => $g['row_count'] > 1);
        $duplicateGroupCount = count($duplicateGroups);
        $affectedRowCount = array_sum(array_map(fn ($g) => $g['row_count'], $duplicateGroups));

        DB::transaction(function () use ($analysis, $duplicateGroupCount, $affectedRowCount, $duplicateGroups) {
            Report::where('analysis_id', $analysis->id)->delete();

            $report = Report::create([
                'analysis_id' => $analysis->id,
                'user_id' => $analysis->user_id,
                'title' => $analysis->label,
                'summary' => null,
                'duplicate_group_count' => $duplicateGroupCount,
                'affected_row_count' => $affectedRowCount,
                'ai_model' => null,
            ]);

            foreach ($duplicateGroups as $group) {
                ReportGroup::create([
                    'report_id' => $report->id,
                    'key_value' => $group['key_value'],
                    'row_numbers' => $group['row_numbers'],
                    'row_count' => $group['row_count'],
                ]);
            }
        });

        $analysis->update([
            'status' => 'done',
            'ai_status' => 'pending',
            'ai_error' => null,
            'ai_retry_after_at' => null,
            'error_message' => null,
            'finished_at' => now(),
        ]);

        if ($dispatchSummary) {
            Bus::dispatch(new SummarizeReport($analysis->id));
        }
    }

    /**
     * Langkah ringkasan AI terpisah (dipanggil oleh SummarizeReport job).
     */
    public function summarizeReport(Analysis $analysis): void
    {
        $report = $analysis->report;
        $source = $analysis->source;
        $config = $analysis->config;

        if (! $report || ! $source || ! $config) {
            $analysis->update([
                'ai_status' => 'failed',
                'ai_error' => 'Laporan, sumber, atau konfigurasi tidak ditemukan untuk ringkasan AI.',
                'error_message' => 'Laporan, sumber, atau konfigurasi tidak ditemukan untuk ringkasan AI.',
            ]);

            return;
        }

        $quota = $this->consumeAiQuota($analysis->user_id);
        if (! $quota['allowed']) {
            $analysis->update([
                'ai_status' => 'quota_exceeded',
                'ai_error' => $quota['reason'],
                'ai_retry_after_at' => $quota['retry_after_at'],
                'error_message' => $quota['reason'],
            ]);

            return;
        }

        try {
            $rows = $this->readRows($source);
        } catch (\Throwable $e) {
            $msg = 'Gagal membaca sampel data untuk AI: '.$e->getMessage();
            $analysis->update([
                'ai_status' => 'failed',
                'ai_error' => $msg,
                'ai_retry_after_at' => null,
                'error_message' => $msg,
            ]);

            return;
        }

        $maxSamples = (int) config('adoublee.ai_sample_rows', 20);
        $samples = $this->buildDuplicateSamples($rows, $report, $maxSamples);
        $topDuplicateGroups = $report->groups()
            ->orderByDesc('row_count')
            ->orderBy('id')
            ->limit(10)
            ->get()
            ->map(function (ReportGroup $group) {
                $keyValue = (string) $group->key_value;
                if (mb_strlen($keyValue) > 140) {
                    $keyValue = mb_substr($keyValue, 0, 137).'...';
                }

                return [
                    'key_value' => $keyValue,
                    'row_count' => (int) $group->row_count,
                    'row_numbers' => $group->row_numbers ?? [],
                ];
            })
            ->values()
            ->all();

        $stats = [
            'total_rows' => max(0, count($rows) - 1),
            'duplicate_group_count' => $report->duplicate_group_count,
            'affected_row_count' => $report->affected_row_count,
            'top_duplicate_groups' => $topDuplicateGroups,
        ];

        $aiResult = $this->summarizeWithAi($stats, [
            'key_columns' => $config->key_columns ?? [],
            'normalize_case' => (bool) ($config->normalize_case ?? true),
            'normalize_trim' => (bool) ($config->normalize_trim ?? true),
        ], $samples);

        if (($aiResult['error'] ?? null) !== null && $aiResult['error'] !== '') {
            $analysis->update([
                'ai_status' => 'failed',
                'ai_error' => $aiResult['error'],
                'ai_retry_after_at' => null,
                'error_message' => $aiResult['error'],
            ]);

            return;
        }

        $report->update([
            'summary' => $aiResult['summary'] ?? null,
            'ai_model' => $aiResult['model'] ?? null,
        ]);

        $analysis->update([
            'ai_status' => 'ok',
            'ai_error' => null,
            'ai_retry_after_at' => null,
            'error_message' => null,
        ]);
    }

    /**
     * Kumpulkan sampel baris untuk AI (maks. $maxSamples). Jika ada duplikat,
     * prioritaskan header + baris-baris yang benar-benar terdeteksi duplikat.
     *
     * @param  array<int, array<int, string>>  $rows
     * @return array<int, array<int, string>>
     */
    protected function buildDuplicateSamples(array $rows, Report $report, int $maxSamples): array
    {
        if (empty($rows) || $maxSamples <= 0) {
            return [];
        }

        if ($report->duplicate_group_count <= 0) {
            return array_slice($rows, 0, $maxSamples);
        }

        $samples = [$rows[0]]; // header
        $seen = [];
        $groups = $report->groups()->orderByDesc('row_count')->orderBy('id')->get();

        foreach ($groups as $group) {
            foreach (($group->row_numbers ?? []) as $rowNum) {
                $idx = (int) $rowNum; // row_numbers adalah 1-based data row (header di index 0)
                if (isset($seen[$idx]) || ! isset($rows[$idx])) {
                    continue;
                }
                $seen[$idx] = true;
                $samples[] = $rows[$idx];
                if (count($samples) >= $maxSamples) {
                    return $samples;
                }
            }
        }

        return count($samples) > 1 ? $samples : array_slice($rows, 0, $maxSamples);
    }

    protected function readRows(Source $source): array
    {
        $service = app(SourceService::class);

        if ($source->type === 'file') {
            if (! $source->storage_path || ! Storage::disk('private')->exists($source->storage_path)) {
                throw new \RuntimeException('Berkas sumber tidak tersedia.');
            }

            $extension = pathinfo($source->storage_path, PATHINFO_EXTENSION) ?: 'csv';

            return $service->readRows(Storage::disk('private')->path($source->storage_path), $extension);
        }

        // Tautan: konversi Google Sheets ke URL ekspor CSV dan simpan temp di folder writable.
        $downloadUrl = $service->resolveDownloadUrl($source->source_url, $source->sheet_gid);
        $contents = $service->fetchWithSsrfGuard($downloadUrl);
        $extension = $service->detectExtensionFromUrl($source->source_url, $contents);
        $temp = $service->writeTempFile($contents);
        try {
            return $service->readRows($temp, $extension);
        } finally {
            @unlink($temp);
        }
    }

    /**
     * Normalisasi nilai kunci dan kelompokkan baris.
     */
    protected function groupDuplicates(array $rows, array $keyColumns, bool $normalizeCase, bool $normalizeTrim): array
    {
        if (empty($keyColumns)) {
            throw new \InvalidArgumentException('Minimal satu kolom kunci harus dipilih.');
        }

        if (count($rows) === 0) {
            return [];
        }

        $header = $rows[0];
        $dataRows = array_slice($rows, 1);

        $keyIndexes = [];
        foreach ($keyColumns as $keyColumn) {
            $index = array_search($keyColumn, $header, true);
            if ($index === false) {
                throw new \InvalidArgumentException('Kolom kunci tidak ditemukan pada sumber: '.$keyColumn);
            }
            $keyIndexes[] = $index;
        }

        $groups = [];
        $rowNumber = 1; // 1-based, tidak termasuk header

        foreach ($dataRows as $dataRow) {
            $keyParts = [];
            foreach ($keyIndexes as $index) {
                $value = $dataRow[$index] ?? '';
                if ($normalizeTrim) {
                    $value = trim((string) $value);
                }
                if ($normalizeCase) {
                    $value = mb_strtolower((string) $value);
                }
                $keyParts[] = $value;
            }

            $key = implode('||', $keyParts);

            if (! isset($groups[$key])) {
                $keyValue = count($keyIndexes) > 1
                    ? implode(' | ', array_map(fn ($idx) => (string) ($dataRow[$idx] ?? ''), $keyIndexes))
                    : (string) ($dataRow[$keyIndexes[0]] ?? '');
                $groups[$key] = [
                    'key_value' => $keyValue,
                    'row_numbers' => [],
                ];
            }

            $groups[$key]['row_numbers'][] = $rowNumber;
            $rowNumber++;
        }

        $result = [];
        foreach ($groups as $key => $group) {
            $result[] = [
                'key_value' => $group['key_value'],
                'row_numbers' => $group['row_numbers'],
                'row_count' => count($group['row_numbers']),
            ];
        }

        return $result;
    }

    protected function summarizeWithAi(array $stats, array $config, array $samples): array
    {
        $summarizer = app(AiSummarizer::class);

        try {
            return $summarizer->summarize($stats, $config, $samples);
        } catch (\Throwable $e) {
            Log::warning('AI summarizer failed', ['error' => $e->getMessage()]);

            return [
                'summary' => null,
                'model' => null,
                'error' => 'AI gagal memberikan ringkasan: '.$e->getMessage(),
            ];
        }
    }

    protected function checkAiQuota(int $userId): bool
    {
        return $this->consumeAiQuota($userId)['allowed'];
    }

    /**
     * Cek kuota AI tanpa menambah counter (dipakai endpoint sinkron retry).
     *
     * @return array{allowed: bool, reason: ?string, retry_after: ?int, retry_after_at: ?CarbonImmutable}
     */
    public function checkAiQuotaStatus(int $userId): array
    {
        $tz = (string) config('adoublee.ai_quota_timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);
        $day = $now->format('Y-m-d');
        $minute = $now->format('Y-m-d-H-i');

        $userLimit = (int) config('adoublee.ai_requests_per_user_per_day', 10);
        $globalLimit = (int) config('adoublee.ai_requests_global_per_day', 200);
        $minuteLimit = (int) config('adoublee.ai_requests_per_minute', 8);

        $userCount = (int) Cache::get('adoublee.ai_quota:user:'.$userId.':'.$day, 0);
        if ($userCount >= $userLimit) {
            $retryAt = $now->endOfDay();

            return [
                'allowed' => false,
                'reason' => 'Batas permintaan AI per pengguna per hari tercapai.',
                'retry_after' => max(1, (int) $now->diffInSeconds($retryAt)),
                'retry_after_at' => $retryAt->utc(),
            ];
        }

        $globalCount = (int) Cache::get('adoublee.ai_quota:global:'.$day, 0);
        if ($globalCount >= $globalLimit) {
            $retryAt = $now->endOfDay();

            return [
                'allowed' => false,
                'reason' => 'Batas permintaan AI global per hari tercapai.',
                'retry_after' => max(1, (int) $now->diffInSeconds($retryAt)),
                'retry_after_at' => $retryAt->utc(),
            ];
        }

        $minuteCount = (int) Cache::get('adoublee.ai_quota:minute:'.$minute, 0);
        if ($minuteCount >= $minuteLimit) {
            $retryAt = $now->endOfMinute()->addSecond();

            return [
                'allowed' => false,
                'reason' => 'Batas laju permintaan AI per menit tercapai.',
                'retry_after' => max(1, (int) $now->diffInSeconds($retryAt)),
                'retry_after_at' => $retryAt->utc(),
            ];
        }

        return [
            'allowed' => true,
            'reason' => null,
            'retry_after' => null,
            'retry_after_at' => null,
        ];
    }

    /**
     * Cek dan konsumsi 3 lapis kuota AI (per-user harian, global harian WIB, dan per-menit).
     *
     * @return array{allowed: bool, reason: ?string, retry_after: ?int, retry_after_at: ?CarbonImmutable}
     */
    protected function consumeAiQuota(int $userId): array
    {
        $status = $this->checkAiQuotaStatus($userId);
        if (! $status['allowed']) {
            return $status;
        }

        $tz = (string) config('adoublee.ai_quota_timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);
        $day = $now->format('Y-m-d');
        $minute = $now->format('Y-m-d-H-i');

        $this->incrementWithExpiry('adoublee.ai_quota:user:'.$userId.':'.$day, $now->endOfDay());
        $this->incrementWithExpiry('adoublee.ai_quota:global:'.$day, $now->endOfDay());
        $this->incrementWithExpiry('adoublee.ai_quota:minute:'.$minute, $now->endOfMinute()->addSecond());

        return $status;
    }

    protected function incrementWithExpiry(string $key, CarbonImmutable $expiresAt): int
    {
        $count = (int) Cache::increment($key);
        if ($count === 1) {
            Cache::put($key, 1, $expiresAt);
        }

        return $count;
    }
}

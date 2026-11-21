<?php

namespace App\Services;

use App\Models\Analysis;
use App\Models\Config;
use App\Models\Report;
use App\Models\Source;
use App\Models\User;
use App\Jobs\ProcessAnalysis;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class AnalysisService
{
    public function index(User $user, array $filters): \Illuminate\Database\Eloquent\Builder
    {
        $query = Analysis::where('user_id', $user->id)->visible();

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
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response()->json([
                    'type' => 'about:blank',
                    'title' => 'Conflict',
                    'status' => 409,
                    'detail' => 'Analisis sedang diproses, tidak dapat diperbarui.',
                ], 409, ['Content-Type' => 'application/problem+json'])
            );
        }

        $payload = [];
        if (isset($data['label'])) {
            $payload['label'] = $data['label'];
        }

        $configChanged = false;
        if (isset($data['config_id'])) {
            $config = Config::where('user_id', $user->id)->findOrFail($data['config_id']);
            if ($analysis->config_id !== $config->id) {
                $payload['config_id'] = $config->id;
                $configChanged = true;
            }
        }

        $analysis->update($payload);

        if ($configChanged) {
            $analysis->update([
                'status' => 'queued',
                'error_message' => null,
                'started_at' => null,
                'finished_at' => null,
            ]);
            Bus::dispatch(new ProcessAnalysis($analysis->id));
        }

        return $analysis->fresh();
    }

    /**
     * Hapus analisis beserta laporan dan tautannya. Tolak jika processing.
     */
    public function destroy(User $user, Analysis $analysis): void
    {
        if ($analysis->status === 'processing') {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response()->json([
                    'type' => 'about:blank',
                    'title' => 'Conflict',
                    'status' => 409,
                    'detail' => 'Analisis sedang diproses, tidak dapat dihapus.',
                ], 409, ['Content-Type' => 'application/problem+json'])
            );
        }

        $analysis->delete(); // cascade: report + groups via analysis_id unique cascade
    }

    /**
     * Uji coba ulang analisis yang gagal.
     */
    public function retry(User $user, Analysis $analysis): Analysis
    {
        if ($analysis->status !== 'failed') {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response()->json([
                    'type' => 'about:blank',
                    'title' => 'Conflict',
                    'status' => 409,
                    'detail' => 'Hanya analisis dengan status failed yang dapat diulang.',
                ], 409, ['Content-Type' => 'application/problem+json'])
            );
        }

        $analysis->update([
            'status' => 'queued',
            'error_message' => null,
            'started_at' => null,
            'finished_at' => null,
        ]);

        Bus::dispatch(new ProcessAnalysis($analysis->id));

        return $analysis->fresh();
    }

    /**
     * Proses analisis (dipanggil oleh ProcessAnalysis job).
     */
    public function process(Analysis $analysis): void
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

        // Langkah 2 & 3: ambil data dan parse dengan batasan baris/kolom.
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

        // Langkah 4: normalisasi dan deteksi duplikat.
        $keyColumns = $config->key_columns ?? [];
        $normalizeCase = (bool) ($config->normalize_case ?? true);
        $normalizeTrim = (bool) ($config->normalize_trim ?? true);

        $groups = $this->groupDuplicates($rows, $keyColumns, $normalizeCase, $normalizeTrim);

        $duplicateGroups = array_filter($groups, fn ($g) => $g['row_count'] > 1);
        $duplicateGroupCount = count($duplicateGroups);
        $affectedRowCount = array_sum(array_map(fn ($g) => $g['row_count'], $duplicateGroups));

        $stats = [
            'total_rows' => count($rows),
            'duplicate_group_count' => $duplicateGroupCount,
            'affected_row_count' => $affectedRowCount,
        ];

        // Langkah 6: payload AI (maksimal 20 baris sampel, tidak seluruh berkas).
        $samples = array_slice($rows, 0, config('adoublee.ai_sample_rows', 20));

        // Langkah 7 & 8: cek kuota AI per user per hari SEBELUM memanggil AI.
        $aiAllowed = $this->checkAiQuota($analysis->user_id);
        if ($aiAllowed) {
            $aiResult = $this->summarizeWithAi($stats, [
                'key_columns' => $keyColumns,
                'normalize_case' => $normalizeCase,
                'normalize_trim' => $normalizeTrim,
            ], $samples);
        } else {
            $aiResult = [
                'summary' => null,
                'model' => null,
                'error' => 'Batas permintaan AI per hari tercapai.',
            ];
        }

        // Langkah 9: simpan report dan report_groups dalam satu transaksi.
        DB::transaction(function () use ($analysis, $stats, $duplicateGroups, $aiResult) {
            Report::where('analysis_id', $analysis->id)->delete();

            $report = Report::create([
                'analysis_id' => $analysis->id,
                'user_id' => $analysis->user_id,
                'title' => $analysis->label,
                'summary' => $aiResult['summary'] ?? null,
                'duplicate_group_count' => $stats['duplicate_group_count'],
                'affected_row_count' => $stats['affected_row_count'],
                'ai_model' => $aiResult['model'] ?? null,
            ]);

            foreach ($duplicateGroups as $group) {
                \App\Models\ReportGroup::create([
                    'report_id' => $report->id,
                    'key_value' => $group['key_value'],
                    'row_numbers' => $group['row_numbers'],
                    'row_count' => $group['row_count'],
                ]);
            }

            if ($aiResult['error'] !== null && $aiResult['error'] !== '') {
                $analysis->update([
                    'error_message' => $aiResult['error'],
                ]);
            }
        });

        // Analisis tetap done meski AI gagal (hanya langkah 3 dan 7 yang gagal membuat failed).
        $analysis->update([
            'status' => 'done',
            'finished_at' => now(),
        ]);
    }

    protected function readRows(Source $source): array
    {
        $service = app(SourceService::class);

        if ($source->type === 'file') {
            if (! $source->storage_path || ! Storage::disk('private')->exists($source->storage_path)) {
                throw new \RuntimeException('Berkas sumber tidak tersedia.');
            }

            $extension = pathinfo($source->storage_path, PATHINFO_EXTENSION) ?? 'csv';

            return $service->readRows(Storage::disk('private')->path($source->storage_path), $extension);
        }

        // Tautan: ambil ulang dengan aturan SSRF yang sama.
        $contents = $service->fetchWithSsrfGuard($source->source_url);
        $extension = $service->detectExtensionFromUrl($source->source_url, $contents);
        $temp = tempnam(sys_get_temp_dir(), 'adoublee_analysis_');
        file_put_contents($temp, $contents);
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
                $groups[$key] = [
                    'key_value' => $dataRow[$keyIndexes[0]] ?? '',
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
        $summarizer = app(\App\Contracts\AiSummarizer::class);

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
        $limit = (int) config('adoublee.ai_requests_per_user_per_day', 20);
        $key = 'adoublee.ai_quota:user:'.$userId.':'.now()->format('Y-m-d');

        $count = \Illuminate\Support\Facades\Cache::increment($key);
        if ($count === 1) {
            \Illuminate\Support\Facades\Cache::put($key, 1, now()->endOfDay());
        }

        return $count <= $limit;
    }
}

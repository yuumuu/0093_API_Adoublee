<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Jobs\DetectDuplicates;
use App\Models\Analysis;
use App\Models\Config;
use App\Models\Source;
use App\Services\AnalysisService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class AnalysisController extends Controller
{
    public function index(Request $request, AnalysisService $analysisService): Response
    {
        $user = Auth::user();
        $userId = (int) $user->id;
        $isAdmin = $user->isAdmin();

        $statusFilter = (string) $request->query('status', '');
        $aiStatusFilter = (string) $request->query('ai_status', '');

        $baseQuery = Analysis::query()->visible()->when(! $isAdmin, fn ($q) => $q->where('user_id', $userId));

        $analyses = (clone $baseQuery)
            ->when(
                in_array($statusFilter, ['queued', 'processing', 'done', 'failed'], true),
                fn ($q) => $q->where('status', $statusFilter),
            )
            ->when(
                in_array($aiStatusFilter, ['pending', 'ok', 'failed', 'quota_exceeded'], true),
                fn ($q) => $q->where('ai_status', $aiStatusFilter),
            )
            ->with([
                'source:id,name',
                'config:id,name',
                'report:id,analysis_id,title,duplicate_group_count,affected_row_count',
            ])
            ->when($isAdmin, fn ($q) => $q->with('user:id,name,email'))
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Analysis $a) => [
                'id' => $a->id,
                'user_id' => $a->user_id,
                'source_id' => $a->source_id,
                'config_id' => $a->config_id,
                'label' => $a->label,
                'status' => $a->status,
                'ai_status' => $a->ai_status ?? 'pending',
                'ai_error' => $a->ai_error,
                'ai_retry_after_at' => $a->ai_retry_after_at?->toIso8601String(),
                'error_message' => $a->error_message,
                'created_at' => $a->created_at?->toIso8601String(),
                'finished_at' => $a->finished_at?->toIso8601String(),
                'user' => $isAdmin && $a->user ? [
                    'id' => $a->user->id,
                    'name' => $a->user->name,
                    'email' => $a->user->email,
                ] : null,
                'source' => $a->source ? ['id' => $a->source->id, 'name' => $a->source->name] : null,
                'config' => $a->config ? ['id' => $a->config->id, 'name' => $a->config->name] : null,
                'report' => $a->report ? [
                    'id' => $a->report->id,
                    'title' => $a->report->title,
                    'duplicate_group_count' => (int) $a->report->duplicate_group_count,
                    'affected_row_count' => (int) $a->report->affected_row_count,
                ] : null,
            ]);

        // Dropdown form buat baru tetap dibatasi milik user yang login agar sesuai kontrak AnalysisService::store()
        $sources = Source::where('user_id', $userId)
            ->latest()
            ->get(['id', 'name', 'row_count'])
            ->map(fn (Source $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'row_count' => (int) $s->row_count,
            ]);

        $configs = Config::where('user_id', $userId)
            ->latest()
            ->get(['id', 'name'])
            ->map(fn (Config $c) => [
                'id' => $c->id,
                'name' => $c->name,
            ]);

        $hasActiveJobs = (clone $baseQuery)
            ->where(function ($q) {
                $q->whereIn('status', ['queued', 'processing'])
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'done')
                            ->where('ai_status', 'pending');
                    });
            })
            ->exists();

        $summaryStats = [
            'total' => (clone $baseQuery)->count(),
            'done' => (clone $baseQuery)->where('status', 'done')->count(),
            'active' => (clone $baseQuery)->where(function ($q) {
                $q->whereIn('status', ['queued', 'processing'])
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'done')
                            ->where('ai_status', 'pending');
                    });
            })->count(),
            'failed' => (clone $baseQuery)->where('status', 'failed')->count(),
            'ai_attention' => (clone $baseQuery)
                ->where('status', 'done')
                ->whereIn('ai_status', ['failed', 'quota_exceeded'])
                ->count(),
        ];

        $aiQuota = $isAdmin
            ? $this->buildGlobalAiQuotaPayload()
            : $this->buildAiQuotaPayload($userId, $analysisService);

        return Inertia::render('Analyses/Index', [
            'analyses' => $analyses,
            'sources' => $sources,
            'configs' => $configs,
            'hasActiveJobs' => $hasActiveJobs,
            'summaryStats' => $summaryStats,
            'aiQuota' => $aiQuota,
            'filters' => [
                'status' => $statusFilter,
                'ai_status' => $aiStatusFilter,
            ],
        ]);
    }

    public function store(Request $request, AnalysisService $analysisService): RedirectResponse
    {
        $validated = $request->validate([
            'source_id' => ['required', 'integer'],
            'config_id' => ['required', 'integer'],
            'label' => ['nullable', 'string', 'max:255'],
            'ai_consent' => ['accepted'],
        ], [
            'ai_consent.accepted' => 'Persetujuan pengiriman sampel ke AI harus dicentang.',
        ]);

        $analysis = $analysisService->store(Auth::user(), [
            'source_id' => $validated['source_id'],
            'config_id' => $validated['config_id'],
            'label' => ($validated['label'] ?? '') !== '' ? $validated['label'] : null,
        ]);

        DetectDuplicates::dispatch($analysis->id);

        return back()->with('success', 'Analisis berhasil diantrekan.');
    }

    public function show(Analysis $analysis, AnalysisService $analysisService): Response
    {
        $this->ensureOwnerOrAdmin($analysis->user_id);

        $isAdmin = Auth::user()->isAdmin();

        $analysis->load([
            'source:id,name,row_count,columns',
            'config:id,name,key_columns,normalize_case,normalize_trim',
            'report:id,analysis_id,title,duplicate_group_count,affected_row_count',
        ]);
        if ($isAdmin) {
            $analysis->load('user:id,name,email');
        }

        $configs = Config::where('user_id', $analysis->user_id)
            ->latest()
            ->get(['id', 'name'])
            ->map(fn (Config $c) => [
                'id' => $c->id,
                'name' => $c->name,
            ]);

        return Inertia::render('Analyses/Show', [
            'analysis' => [
                'id' => $analysis->id,
                'user_id' => $analysis->user_id,
                'source_id' => $analysis->source_id,
                'config_id' => $analysis->config_id,
                'label' => $analysis->label,
                'status' => $analysis->status,
                'ai_status' => $analysis->ai_status ?? 'pending',
                'ai_error' => $analysis->ai_error,
                'ai_retry_after_at' => $analysis->ai_retry_after_at?->toIso8601String(),
                'ai_consent_at' => $analysis->ai_consent_at?->toIso8601String(),
                'error_message' => $analysis->error_message,
                'started_at' => $analysis->started_at?->toIso8601String(),
                'finished_at' => $analysis->finished_at?->toIso8601String(),
                'created_at' => $analysis->created_at?->toIso8601String(),
                'user' => $isAdmin && $analysis->user ? [
                    'id' => $analysis->user->id,
                    'name' => $analysis->user->name,
                    'email' => $analysis->user->email,
                ] : null,
                'source' => $analysis->source ? [
                    'id' => $analysis->source->id,
                    'name' => $analysis->source->name,
                    'row_count' => (int) $analysis->source->row_count,
                    'columns' => $analysis->source->columns ?? [],
                ] : null,
                'config' => $analysis->config ? [
                    'id' => $analysis->config->id,
                    'name' => $analysis->config->name,
                    'key_columns' => $analysis->config->key_columns ?? [],
                    'normalize_case' => (bool) $analysis->config->normalize_case,
                    'normalize_trim' => (bool) $analysis->config->normalize_trim,
                ] : null,
                'report' => $analysis->report ? [
                    'id' => $analysis->report->id,
                    'title' => $analysis->report->title,
                    'duplicate_group_count' => (int) $analysis->report->duplicate_group_count,
                    'affected_row_count' => (int) $analysis->report->affected_row_count,
                ] : null,
            ],
            'configs' => $configs,
            'aiQuota' => $this->buildAiQuotaPayload($analysis->user_id, $analysisService),
        ]);
    }

    public function update(Request $request, Analysis $analysis, AnalysisService $analysisService): RedirectResponse
    {
        $this->ensureOwnerOrAdmin($analysis->user_id);

        $validated = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'config_id' => ['nullable', 'integer'],
            'ai_consent' => ['nullable', 'boolean'],
        ]);

        try {
            $analysisService->update(Auth::user(), $analysis, $validated);
        } catch (HttpResponseException $e) {
            $response = $e->getResponse();
            $status = $response->getStatusCode();
            $payload = json_decode((string) $response->getContent(), true);
            $detail = is_array($payload) && isset($payload['detail'])
                ? (string) $payload['detail']
                : 'Gagal memperbarui analisis.';

            if ($status === 422) {
                return back()->withErrors(['ai_consent' => $detail]);
            }

            return back()->with('error', $detail);
        }

        return back()->with('success', 'Analisis berhasil diperbarui.');
    }

    public function retry(Analysis $analysis, AnalysisService $analysisService): RedirectResponse
    {
        $this->ensureOwnerOrAdmin($analysis->user_id);

        $wasAiRetry = $analysis->status === 'done';

        try {
            $analysisService->retry(Auth::user(), $analysis);
        } catch (HttpResponseException $e) {
            $response = $e->getResponse();
            $status = $response->getStatusCode();
            $payload = json_decode((string) $response->getContent(), true);
            $detail = is_array($payload) && isset($payload['detail'])
                ? (string) $payload['detail']
                : 'Permintaan tidak dapat diproses.';

            if ($status === 429) {
                $retryAfterHeader = $response->headers->get('Retry-After');
                $retryAt = $analysis->fresh()?->ai_retry_after_at;
                $waitText = '';

                if ($retryAt !== null) {
                    $formattedWib = $retryAt->setTimezone((string) config('adoublee.ai_quota_timezone', 'Asia/Jakarta'))->format('d M Y, H:i');
                    $waitText = " Silakan coba lagi setelah {$formattedWib} WIB.";
                } elseif (is_numeric($retryAfterHeader) && (int) $retryAfterHeader > 0) {
                    $secs = (int) $retryAfterHeader;
                    $waitText = $secs >= 3600
                        ? ' Silakan coba lagi dalam sekitar '.ceil($secs / 3600).' jam.'
                        : ' Silakan coba lagi dalam sekitar '.max(1, (int) ceil($secs / 60)).' menit.';
                }

                return back()->with('error', $detail.$waitText);
            }

            return back()->with('error', $detail);
        } catch (\Throwable) {
            return back()->with('error', 'Analisis tidak dapat diulang saat ini.');
        }

        return back()->with(
            'success',
            $wasAiRetry ? 'Ringkasan AI diantrekan ulang.' : 'Analisis duplikasi diantrekan ulang.',
        );
    }

    public function destroy(Analysis $analysis, AnalysisService $analysisService): RedirectResponse
    {
        $this->ensureOwnerOrAdmin($analysis->user_id);

        try {
            $analysisService->destroy(Auth::user(), $analysis);
        } catch (\Throwable) {
            return back()->with('error', 'Analisis sedang diproses dan tidak dapat dihapus.');
        }

        return back()->with('success', 'Analisis berhasil dihapus.');
    }

    /**
     * @return array{used: int, limit: int, allowed: bool, reason: ?string, retry_after_at: ?string, timezone: string, scope: string}
     */
    private function buildAiQuotaPayload(int $userId, AnalysisService $analysisService): array
    {
        $tz = (string) config('adoublee.ai_quota_timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);
        $limit = max(1, (int) config('adoublee.ai_requests_per_user_per_day', 10));
        $used = (int) Cache::get('adoublee.ai_quota:user:'.$userId.':'.$now->format('Y-m-d'), 0);
        $status = $analysisService->checkAiQuotaStatus($userId);

        return [
            'used' => $used,
            'limit' => $limit,
            'allowed' => (bool) ($status['allowed'] ?? true),
            'reason' => $status['reason'] ?? null,
            'retry_after_at' => isset($status['retry_after_at']) && $status['retry_after_at'] !== null
                ? $status['retry_after_at']->toIso8601String()
                : null,
            'timezone' => 'WIB',
            'scope' => 'user',
        ];
    }

    /**
     * @return array{used: int, limit: int, allowed: bool, reason: ?string, retry_after_at: ?string, timezone: string, scope: string}
     */
    private function buildGlobalAiQuotaPayload(): array
    {
        $tz = (string) config('adoublee.ai_quota_timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($tz);
        $limit = max(1, (int) config('adoublee.ai_requests_global_per_day', 200));
        $used = (int) Cache::get('adoublee.ai_quota:global:'.$now->format('Y-m-d'), 0);
        $allowed = $used < $limit;

        return [
            'used' => $used,
            'limit' => $limit,
            'allowed' => $allowed,
            'reason' => $allowed ? null : 'Batas permintaan AI global per hari tercapai.',
            'retry_after_at' => $allowed ? null : $now->endOfDay()->utc()->toIso8601String(),
            'timezone' => 'WIB',
            'scope' => 'global',
        ];
    }

    private function ensureOwnerOrAdmin(int $ownerId): void
    {
        $user = Auth::user();
        if ($ownerId !== $user->id && ! $user->isAdmin()) {
            abort(404);
        }
    }
}

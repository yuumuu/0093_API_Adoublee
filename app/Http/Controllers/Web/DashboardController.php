<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Analysis;
use App\Models\Config;
use App\Models\Report;
use App\Models\Share;
use App\Models\Source;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $userId = (int) $user->id;
        $isAdmin = $user->isAdmin();

        $range = (string) $request->query('range', '30d');
        if (! in_array($range, ['7d', '30d', 'all'], true)) {
            $range = '30d';
        }

        $now = CarbonImmutable::now();
        [$rangeStart, $prevStart, $prevEnd, $periodLabel, $prevLabel] = match ($range) {
            '7d' => [
                $now->subDays(6)->startOfDay(),
                $now->subDays(13)->startOfDay(),
                $now->subDays(7)->endOfDay(),
                '7 Hari Terakhir',
                '7 hari sebelumnya',
            ],
            '30d' => [
                $now->subDays(29)->startOfDay(),
                $now->subDays(59)->startOfDay(),
                $now->subDays(30)->endOfDay(),
                '30 Hari Terakhir',
                '30 hari sebelumnya',
            ],
            default => [null, null, null, 'Semua Waktu', null],
        };

        $sourcesBase = Source::query()->when(! $isAdmin, fn ($q) => $q->where('user_id', $userId));
        $configsBase = Config::query()->when(! $isAdmin, fn ($q) => $q->where('user_id', $userId));
        $reportsBase = Report::query()->when(! $isAdmin, fn ($q) => $q->where('user_id', $userId));
        $sharesBase = Share::query()->when(! $isAdmin, fn ($q) => $q->where('user_id', $userId));
        $analysesBase = Analysis::query()->visible()->when(! $isAdmin, fn ($q) => $q->where('user_id', $userId));

        $sourcesCount = (clone $sourcesBase)->count();
        $configsCount = (clone $configsBase)->count();
        $reportsCount = (clone $reportsBase)->count();
        $activeSharesCount = (clone $sharesBase)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', $now)
            ->count();
        $activeJobsCount = (clone $analysesBase)
            ->where(function ($q) {
                $q->whereIn('status', ['queued', 'processing'])
                    ->orWhere(function ($q2) {
                        $q2->where('status', 'done')
                            ->where('ai_status', 'pending');
                    });
            })
            ->count();
        $totalRowsIndexed = (int) (clone $sourcesBase)->sum('row_count');

        $analysesQuery = clone $analysesBase;
        $reportsQuery = clone $reportsBase;

        if ($rangeStart !== null) {
            $analysesQuery->where('created_at', '>=', $rangeStart);
            $reportsQuery->where('created_at', '>=', $rangeStart);
        }

        $analysesCount = (clone $analysesQuery)->count();
        $duplicateGroupsTotal = (int) (clone $reportsQuery)->sum('duplicate_group_count');
        $affectedRowsTotal = (int) (clone $reportsQuery)->sum('affected_row_count');

        $analysesChangePct = null;
        $duplicatesChangePct = null;
        if ($prevStart !== null && $prevEnd !== null) {
            $prevAnalyses = (clone $analysesBase)
                ->whereBetween('created_at', [$prevStart, $prevEnd])
                ->count();
            $prevDuplicates = (int) (clone $reportsBase)
                ->whereBetween('created_at', [$prevStart, $prevEnd])
                ->sum('duplicate_group_count');

            $analysesChangePct = $this->calcChangePct($analysesCount, $prevAnalyses);
            $duplicatesChangePct = $this->calcChangePct($duplicateGroupsTotal, $prevDuplicates);
        }

        // Daily activity & sparklines (7 hari terakhir — 100% portable SQLite/MySQL)
        $sevenDaysAgo = $now->subDays(6)->startOfDay();
        $recent7Sources = (clone $sourcesBase)->where('created_at', '>=', $sevenDaysAgo)->get(['created_at']);
        $recent7Analyses = (clone $analysesBase)->where('created_at', '>=', $sevenDaysAgo)->get(['status', 'created_at']);
        $recent7Reports = (clone $reportsBase)->where('created_at', '>=', $sevenDaysAgo)->get(['duplicate_group_count', 'created_at']);

        $dailyActivity = [];
        $sparkSources = [];
        $sparkAnalyses = [];
        $sparkDuplicates = [];
        $sparkReports = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = $now->subDays($i);
            $key = $day->format('Y-m-d');

            $daySources = $recent7Sources->filter(fn ($s) => $s->created_at?->format('Y-m-d') === $key)->count();
            $dayAnalysesAll = $recent7Analyses->filter(fn ($a) => $a->created_at?->format('Y-m-d') === $key);
            $dayAnalysesDone = $dayAnalysesAll->where('status', 'done')->count();
            $dayReports = $recent7Reports->filter(fn ($r) => $r->created_at?->format('Y-m-d') === $key);
            $dayDupGroups = (int) $dayReports->sum('duplicate_group_count');

            $dailyActivity[] = [
                'label' => $day->locale('id')->translatedFormat('d M Y'),
                'short_label' => $day->locale('id')->translatedFormat('d M'),
                'analyses_done' => $dayAnalysesDone,
                'duplicate_groups' => $dayDupGroups,
            ];

            $sparkSources[] = $daySources;
            $sparkAnalyses[] = $dayAnalysesAll->count();
            $sparkDuplicates[] = $dayDupGroups;
            $sparkReports[] = $dayReports->count();
        }

        // Weekly activity (6 minggu terakhir)
        $sixWeeksAgo = $now->startOfWeek()->subWeeks(5);
        $recent6WAnalyses = (clone $analysesBase)->where('created_at', '>=', $sixWeeksAgo)->get(['status', 'created_at']);
        $recent6WReports = (clone $reportsBase)->where('created_at', '>=', $sixWeeksAgo)->get(['duplicate_group_count', 'created_at']);

        $weeklyActivity = [];
        for ($w = 5; $w >= 0; $w--) {
            $weekStart = $now->startOfWeek()->subWeeks($w);
            $weekEnd = $weekStart->endOfWeek();

            $wDone = $recent6WAnalyses->filter(
                fn ($a) => $a->status === 'done' && $a->created_at && $a->created_at->between($weekStart, $weekEnd),
            )->count();
            $wDup = (int) $recent6WReports->filter(
                fn ($r) => $r->created_at && $r->created_at->between($weekStart, $weekEnd),
            )->sum('duplicate_group_count');

            $weeklyActivity[] = [
                'label' => 'Minggu '.$weekStart->locale('id')->translatedFormat('d M'),
                'short_label' => $weekStart->locale('id')->translatedFormat('d M'),
                'analyses_done' => $wDone,
                'duplicate_groups' => $wDup,
            ];
        }

        // Status breakdown (in selected range)
        $statusCounts = (clone $analysesQuery)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusBreakdown = [
            ['key' => 'done', 'label' => 'Selesai', 'count' => (int) ($statusCounts['done'] ?? 0)],
            ['key' => 'processing', 'label' => 'Diproses', 'count' => (int) ($statusCounts['processing'] ?? 0)],
            ['key' => 'queued', 'label' => 'Antre', 'count' => (int) ($statusCounts['queued'] ?? 0)],
            ['key' => 'failed', 'label' => 'Gagal', 'count' => (int) ($statusCounts['failed'] ?? 0)],
        ];

        // Source composition & recent sources
        $fileCount = (clone $sourcesBase)->where('type', 'file')->count();
        $linkCount = (clone $sourcesBase)->where('type', 'link')->count();

        $recentSources = (clone $sourcesBase)
            ->when($isAdmin, fn ($q) => $q->with('user:id,name,email'))
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Source $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'type' => $s->type,
                'row_count' => (int) $s->row_count,
                'columns_count' => count($s->columns ?? []),
                'created_at' => $s->created_at?->toIso8601String(),
                'user' => $isAdmin && $s->user ? [
                    'id' => $s->user->id,
                    'name' => $s->user->name,
                    'email' => $s->user->email,
                ] : null,
            ]);

        // Top reports by duplicate groups
        $topReports = (clone $reportsQuery)
            ->when($isAdmin, fn ($q) => $q->with('user:id,name,email'))
            ->orderByDesc('duplicate_group_count')
            ->orderByDesc('affected_row_count')
            ->limit(5)
            ->get()
            ->map(fn (Report $r) => [
                'id' => $r->id,
                'title' => $r->title,
                'duplicate_group_count' => (int) $r->duplicate_group_count,
                'affected_row_count' => (int) $r->affected_row_count,
                'ai_model' => $r->ai_model,
                'user' => $isAdmin && $r->user ? [
                    'id' => $r->user->id,
                    'name' => $r->user->name,
                    'email' => $r->user->email,
                ] : null,
            ]);

        // Data quality health meter
        $cleanRatePct = $totalRowsIndexed > 0
            ? round(max(0, min(100, (($totalRowsIndexed - $affectedRowsTotal) / $totalRowsIndexed) * 100)), 1)
            : 100.0;
        $healthStatus = $cleanRatePct >= 90 ? 'healthy' : ($cleanRatePct >= 70 ? 'watch' : 'critical');

        // Daily AI quota usage (from AnalysisService cache key, WIB timezone)
        $aiTz = (string) config('adoublee.ai_quota_timezone', 'Asia/Jakarta');
        $aiNow = CarbonImmutable::now($aiTz);
        if ($isAdmin) {
            $aiLimit = max(1, (int) config('adoublee.ai_requests_global_per_day', 200));
            $aiUsed = (int) Cache::get('adoublee.ai_quota:global:'.$aiNow->format('Y-m-d'), 0);
            $aiScope = 'global';
        } else {
            $aiLimit = max(1, (int) config('adoublee.ai_requests_per_user_per_day', 10));
            $aiUsed = (int) Cache::get('adoublee.ai_quota:user:'.$userId.':'.$aiNow->format('Y-m-d'), 0);
            $aiScope = 'user';
        }
        $aiPct = round(min(100, ($aiUsed / $aiLimit) * 100), 1);

        // Recent analyses
        $recentAnalyses = (clone $analysesBase)
            ->with([
                'source:id,name',
                'config:id,name',
                'report:id,analysis_id,title,duplicate_group_count,affected_row_count',
            ])
            ->when($isAdmin, fn ($q) => $q->with('user:id,name,email'))
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (Analysis $a) => [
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
                'started_at' => $a->started_at?->toIso8601String(),
                'finished_at' => $a->finished_at?->toIso8601String(),
                'created_at' => $a->created_at?->toIso8601String(),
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

        return Inertia::render('Dashboard', [
            'filters' => ['range' => $range],
            'summary' => [
                'period_label' => $periodLabel,
                'sources_count' => $sourcesCount,
                'configs_count' => $configsCount,
                'analyses_count' => $analysesCount,
                'reports_count' => $reportsCount,
                'active_shares_count' => $activeSharesCount,
                'active_jobs_count' => $activeJobsCount,
                'total_rows_indexed' => $totalRowsIndexed,
                'duplicate_groups_total' => $duplicateGroupsTotal,
                'affected_rows_total' => $affectedRowsTotal,
                'comparison' => [
                    'prev_label' => $prevLabel,
                    'analyses_change_pct' => $analysesChangePct,
                    'duplicates_change_pct' => $duplicatesChangePct,
                ],
                'sparklines' => [
                    'sources' => $sparkSources,
                    'analyses' => $sparkAnalyses,
                    'duplicates' => $sparkDuplicates,
                    'reports' => $sparkReports,
                ],
                'daily_activity' => $dailyActivity,
                'weekly_activity' => $weeklyActivity,
                'status_breakdown' => $statusBreakdown,
                'source_composition' => [
                    'file_count' => $fileCount,
                    'link_count' => $linkCount,
                    'total_count' => $fileCount + $linkCount,
                ],
                'recent_sources' => $recentSources,
                'top_reports' => $topReports,
                'data_health' => [
                    'status' => $healthStatus,
                    'clean_rate_pct' => $cleanRatePct,
                    'total_rows_scanned' => $totalRowsIndexed,
                    'affected_rows' => $affectedRowsTotal,
                ],
                'ai_quota' => [
                    'used' => $aiUsed,
                    'limit' => $aiLimit,
                    'pct' => $aiPct,
                    'timezone' => 'WIB',
                    'scope' => $aiScope,
                ],
                'recent_analyses' => $recentAnalyses,
            ],
        ]);
    }

    private function calcChangePct(int $current, int $previous): ?float
    {
        if ($previous === 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}

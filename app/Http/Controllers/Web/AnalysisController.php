<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Jobs\DetectDuplicates;
use App\Models\Analysis;
use App\Models\Config;
use App\Models\Source;
use App\Services\AnalysisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AnalysisController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = (string) $request->query('status', '');

        $analyses = Analysis::where('user_id', Auth::id())
            ->visible()
            ->when(
                in_array($statusFilter, ['queued', 'processing', 'done', 'failed'], true),
                fn ($q) => $q->where('status', $statusFilter),
            )
            ->with(['source:id,name', 'config:id,name', 'report:id,analysis_id,title'])
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Analysis $a) => [
                'id' => $a->id,
                'source_id' => $a->source_id,
                'config_id' => $a->config_id,
                'label' => $a->label,
                'status' => $a->status,
                'error_message' => $a->error_message,
                'created_at' => $a->created_at?->toIso8601String(),
                'finished_at' => $a->finished_at?->toIso8601String(),
                'source' => $a->source ? ['id' => $a->source->id, 'name' => $a->source->name] : null,
                'config' => $a->config ? ['id' => $a->config->id, 'name' => $a->config->name] : null,
                'report' => $a->report ? ['id' => $a->report->id, 'title' => $a->report->title] : null,
            ]);

        $sources = Source::where('user_id', Auth::id())
            ->latest()
            ->get(['id', 'name', 'row_count'])
            ->map(fn (Source $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'row_count' => (int) $s->row_count,
            ]);

        $configs = Config::where('user_id', Auth::id())
            ->latest()
            ->get(['id', 'name'])
            ->map(fn (Config $c) => [
                'id' => $c->id,
                'name' => $c->name,
            ]);

        $hasActiveJobs = Analysis::where('user_id', Auth::id())
            ->visible()
            ->queuedOrProcessing()
            ->exists();

        return Inertia::render('Analyses/Index', [
            'analyses' => $analyses,
            'sources' => $sources,
            'configs' => $configs,
            'hasActiveJobs' => $hasActiveJobs,
            'filters' => [
                'status' => $statusFilter,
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

    public function show(Analysis $analysis): Response
    {
        $this->ensureOwnerOrAdmin($analysis->user_id);

        $analysis->load(['source:id,name', 'config:id,name', 'report:id,analysis_id,title,duplicate_group_count,affected_row_count']);

        return Inertia::render('Analyses/Show', [
            'analysis' => [
                'id' => $analysis->id,
                'source_id' => $analysis->source_id,
                'config_id' => $analysis->config_id,
                'label' => $analysis->label,
                'status' => $analysis->status,
                'error_message' => $analysis->error_message,
                'started_at' => $analysis->started_at?->toIso8601String(),
                'finished_at' => $analysis->finished_at?->toIso8601String(),
                'created_at' => $analysis->created_at?->toIso8601String(),
                'source' => $analysis->source ? ['id' => $analysis->source->id, 'name' => $analysis->source->name] : null,
                'config' => $analysis->config ? ['id' => $analysis->config->id, 'name' => $analysis->config->name] : null,
                'report' => $analysis->report ? [
                    'id' => $analysis->report->id,
                    'title' => $analysis->report->title,
                    'duplicate_group_count' => (int) $analysis->report->duplicate_group_count,
                    'affected_row_count' => (int) $analysis->report->affected_row_count,
                ] : null,
            ],
        ]);
    }

    public function retry(Analysis $analysis, AnalysisService $analysisService): RedirectResponse
    {
        $this->ensureOwnerOrAdmin($analysis->user_id);

        try {
            $analysisService->retry(Auth::user(), $analysis);
        } catch (\Throwable) {
            return back()->with('error', 'Hanya analisis berstatus failed yang dapat diulang.');
        }

        return back()->with('success', 'Analisis diantrekan ulang.');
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

    private function ensureOwnerOrAdmin(int $ownerId): void
    {
        $user = Auth::user();
        if ($ownerId !== $user->id && ! $user->isAdmin()) {
            abort(404);
        }
    }
}

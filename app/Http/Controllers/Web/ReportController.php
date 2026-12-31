<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $user = Auth::user();
        $userId = (int) $user->id;
        $isAdmin = $user->isAdmin();

        $search = (string) $request->query('search', '');

        $baseQuery = Report::query()->when(! $isAdmin, fn ($q) => $q->where('user_id', $userId));
        $summaryStats = [
            'total' => (clone $baseQuery)->count(),
            'total_groups' => (int) (clone $baseQuery)->sum('duplicate_group_count'),
            'total_affected_rows' => (int) (clone $baseQuery)->sum('affected_row_count'),
            'with_ai_summary' => (clone $baseQuery)->whereNotNull('summary')->where('summary', '!=', '')->count(),
        ];

        $reports = (clone $baseQuery)
            ->with('analysis:id,label,status,ai_status,ai_error,ai_retry_after_at')
            ->when($isAdmin, fn ($q) => $q->with('user:id,name,email'))
            ->when($search !== '', function ($q) use ($search, $isAdmin) {
                $q->where(function ($nested) use ($search, $isAdmin) {
                    $nested->where('title', 'like', '%'.$search.'%');
                    if ($isAdmin) {
                        $nested->orWhereHas('user', fn ($uq) => $uq->where('email', 'like', '%'.$search.'%'));
                    }
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Report $r) => [
                'id' => $r->id,
                'user_id' => $r->user_id,
                'analysis_id' => $r->analysis_id,
                'title' => $r->title,
                'notes' => $r->notes,
                'summary' => $r->summary,
                'ai_generated' => $r->summary !== null && $r->summary !== '',
                'duplicate_group_count' => (int) $r->duplicate_group_count,
                'affected_row_count' => (int) $r->affected_row_count,
                'ai_model' => $r->ai_model,
                'created_at' => $r->created_at?->toIso8601String(),
                'user' => $isAdmin && $r->user ? [
                    'id' => $r->user->id,
                    'name' => $r->user->name,
                    'email' => $r->user->email,
                ] : null,
                'analysis' => $r->analysis ? [
                    'id' => $r->analysis->id,
                    'label' => $r->analysis->label,
                    'status' => $r->analysis->status,
                    'ai_status' => $r->analysis->ai_status ?? 'pending',
                    'ai_error' => $r->analysis->ai_error,
                    'ai_retry_after_at' => $r->analysis->ai_retry_after_at?->toIso8601String(),
                ] : null,
            ]);

        return Inertia::render('Reports/Index', [
            'reports' => $reports,
            'summaryStats' => $summaryStats,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function show(Report $report): Response
    {
        $this->ensureOwnerOrAdmin($report->user_id);

        $isAdmin = Auth::user()->isAdmin();

        $report->load('analysis:id,label,status,ai_status,ai_error,ai_retry_after_at,source_id,config_id');
        if ($isAdmin) {
            $report->load('user:id,name,email');
        }

        $groups = $report->groups()
            ->orderBy('id')
            ->paginate(15)
            ->through(fn ($g) => [
                'id' => $g->id,
                'key_value' => $g->key_value,
                'row_numbers' => $g->row_numbers ?? [],
                'row_count' => (int) $g->row_count,
            ]);

        return Inertia::render('Reports/Show', [
            'report' => [
                'id' => $report->id,
                'user_id' => $report->user_id,
                'analysis_id' => $report->analysis_id,
                'title' => $report->title,
                'notes' => $report->notes,
                'summary' => $report->summary,
                'ai_generated' => $report->summary !== null && $report->summary !== '',
                'duplicate_group_count' => (int) $report->duplicate_group_count,
                'affected_row_count' => (int) $report->affected_row_count,
                'ai_model' => $report->ai_model,
                'created_at' => $report->created_at?->toIso8601String(),
                'user' => $isAdmin && $report->user ? [
                    'id' => $report->user->id,
                    'name' => $report->user->name,
                    'email' => $report->user->email,
                ] : null,
                'analysis' => $report->analysis ? [
                    'id' => $report->analysis->id,
                    'label' => $report->analysis->label,
                    'status' => $report->analysis->status,
                    'ai_status' => $report->analysis->ai_status ?? 'pending',
                    'ai_error' => $report->analysis->ai_error,
                    'ai_retry_after_at' => $report->analysis->ai_retry_after_at?->toIso8601String(),
                ] : null,
            ],
            'groups' => $groups,
        ]);
    }

    public function update(Request $request, Report $report, ReportService $reportService): RedirectResponse
    {
        $this->ensureOwnerOrAdmin($report->user_id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $reportService->update($report, $validated);

        return back()->with('success', 'Laporan berhasil diperbarui.');
    }

    public function export(Report $report, ReportService $reportService): StreamedResponse
    {
        $this->ensureOwnerOrAdmin($report->user_id);

        $csv = $reportService->export($report, 'csv');
        $fileName = 'laporan_'.$report->id.'.csv';

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(Report $report, ReportService $reportService): RedirectResponse
    {
        $this->ensureOwnerOrAdmin($report->user_id);

        $reportService->destroy($report);

        return redirect()->route('reports.index')->with('success', 'Laporan dihapus.');
    }

    private function ensureOwnerOrAdmin(int $ownerId): void
    {
        $user = Auth::user();
        if ($ownerId !== $user->id && ! $user->isAdmin()) {
            abort(404);
        }
    }
}

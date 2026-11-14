<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Resources\Api\V1\ReportResource;
use App\Models\Report;
use App\Services\AuditService;
use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends BaseController
{
    public function index(Request $request, ReportService $reportService)
    {
        $filters = $request->only(['user_id', 'search', 'from', 'to']);
        $perPage = $this->perPage($request);

        $query = Report::query();

        if (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        if (! empty($filters['search'])) {
            $query->where('title', 'like', '%'.$filters['search'].'%');
        }
        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return $query->latest()->cursorPaginate($perPage)->through(fn ($r) => new ReportResource($r));
    }

    public function show(Request $request, Report $report, AuditService $auditService)
    {
        $auditService->write($this->authUser(), 'admin.report.viewed', Report::class, $report->id, $request);

        return new ReportResource($report->load('groups'));
    }

    public function update(Request $request, Report $report, ReportService $reportService, AuditService $auditService)
    {
        $validated = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ]);

        $report = $reportService->update($report, $validated);

        $auditService->write($this->authUser(), 'admin.report.updated', Report::class, $report->id, $request);

        return new ReportResource($report);
    }

    public function destroy(Report $report, ReportService $reportService, AuditService $auditService, Request $request)
    {
        $reportService->destroy($report);

        $auditService->write($this->authUser(), 'admin.report.deleted', Report::class, $report->id, $request);

        return response()->json(null, 204);
    }

    protected function perPage(Request $request): int
    {
        $perPage = (int) ($request->query('per_page', 20));
        if ($perPage < 1) {
            $perPage = 20;
        }
        if ($perPage > 50) {
            $perPage = 50;
        }

        return $perPage;
    }
}

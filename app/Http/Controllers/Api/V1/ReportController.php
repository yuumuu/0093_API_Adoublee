<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\UpdateReportRequest;
use App\Http\Resources\Api\V1\ReportGroupResource;
use App\Http\Resources\Api\V1\ReportResource;
use App\Models\Report;
use App\Services\AuditService;
use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends BaseController
{
    public function index(Request $request, ReportService $reportService)
    {
        $filters = $request->only(['search', 'from', 'to']);
        $perPage = $this->perPage($request);

        return $reportService->index($this->authUser(), $filters)
            ->cursorPaginate($perPage)
            ->through(fn ($r) => new ReportResource($r));
    }

    public function show(Request $request, Report $report, ReportService $reportService, AuditService $auditService)
    {
        $this->authorizeOr404('view', $report);

        $auditService->write($this->authUser(), 'report.viewed', Report::class, $report->id, $request);

        return new ReportResource($reportService->show($this->authUser(), $report));
    }

    public function update(UpdateReportRequest $request, Report $report, ReportService $reportService, AuditService $auditService)
    {
        $this->authorizeOr404('update', $report);

        $report = $reportService->update($report, $request->validated());

        $auditService->write($this->authUser(), 'report.updated', Report::class, $report->id, $request);

        return new ReportResource($report);
    }

    public function destroy(Report $report, ReportService $reportService, AuditService $auditService, Request $request)
    {
        $this->authorizeOr404('delete', $report);

        $reportService->destroy($report);

        $auditService->write($this->authUser(), 'report.deleted', Report::class, $report->id, $request);

        return response()->json(null, 204);
    }

    public function groups(Request $request, Report $report, ReportService $reportService)
    {
        $this->authorizeOr404('view', $report);

        $perPage = $this->perPage($request);

        return $reportService->groups($report, $perPage)->through(fn ($g) => new ReportGroupResource($g));
    }

    public function export(Request $request, Report $report, ReportService $reportService)
    {
        $this->authorizeOr404('view', $report);

        $format = $request->query('format', 'csv');

        try {
            $csv = $reportService->export($report, $format);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'type' => 'about:blank',
                'title' => 'Unprocessable',
                'status' => 422,
                'detail' => $e->getMessage(),
            ], 422, ['Content-Type' => 'application/problem+json']);
        }

        $fileName = 'laporan_'.$report->id.'.csv';

        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="'.$fileName.'"');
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

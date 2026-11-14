<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Resources\Api\V1\AnalysisResource;
use App\Models\Analysis;
use App\Services\AnalysisService;
use App\Services\AuditService;
use Illuminate\Http\Request;

class AnalysisController extends BaseController
{
    public function index(Request $request, AnalysisService $analysisService)
    {
        $filters = $request->only(['user_id', 'status', 'source_id', 'from', 'to']);
        $perPage = $this->perPage($request);

        $query = Analysis::query();

        if (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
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

        return $query->latest()->cursorPaginate($perPage)->through(fn ($a) => new AnalysisResource($a));
    }

    public function show(Request $request, Analysis $analysis, AuditService $auditService)
    {
        $auditService->write($this->authUser(), 'admin.analysis.viewed', Analysis::class, $analysis->id, $request);

        return new AnalysisResource($analysis->load(['source', 'config']));
    }

    public function update(Request $request, Analysis $analysis, AnalysisService $analysisService, AuditService $auditService)
    {
        $validated = $request->validate([
            'label' => ['sometimes', 'required', 'string', 'max:255'],
            'config_id' => ['sometimes', 'required', 'exists:configs,id'],
        ]);

        try {
            $analysis = $analysisService->update($this->authUser(), $analysis, $validated);
        } catch (\Illuminate\Http\Exceptions\HttpResponseException $e) {
            throw $e;
        }

        $auditService->write($this->authUser(), 'admin.analysis.updated', Analysis::class, $analysis->id, $request);

        return new AnalysisResource($analysis->load(['source', 'config']));
    }

    public function destroy(Analysis $analysis, AnalysisService $analysisService, AuditService $auditService, Request $request)
    {
        try {
            $analysisService->destroy($this->authUser(), $analysis);
        } catch (\Illuminate\Http\Exceptions\HttpResponseException $e) {
            throw $e;
        }

        $auditService->write($this->authUser(), 'admin.analysis.deleted', Analysis::class, $analysis->id, $request);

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

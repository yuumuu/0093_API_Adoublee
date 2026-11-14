<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\AnalysisResource;
use App\Models\Analysis;
use App\Services\AuditService;
use Illuminate\Http\Request;

class HistoryController extends BaseController
{
    public function index(Request $request, AuditService $auditService)
    {
        $filters = $request->only(['source_id', 'from', 'to']);
        $perPage = $this->perPage($request);

        $query = $this->scopeOwned(Analysis::query())->visible();

        if (! empty($filters['source_id'])) {
            $query->where('source_id', $filters['source_id']);
        }
        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        $auditService->write($this->authUser(), 'history.viewed', 'history', 0, $request);

        return $query->latest()->cursorPaginate($perPage)->through(fn ($a) => new AnalysisResource($a));
    }

    public function destroy(Request $request, Analysis $analysis, AuditService $auditService)
    {
        $this->authorizeOr404('delete', $analysis);

        $analysis->update(['hidden_at' => now()]);

        $auditService->write($this->authUser(), 'history.deleted', Analysis::class, $analysis->id, $request);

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

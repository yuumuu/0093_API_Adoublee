<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\StoreAnalysisRequest;
use App\Http\Requests\Api\V1\UpdateAnalysisRequest;
use App\Http\Resources\Api\V1\AnalysisResource;
use App\Jobs\ProcessAnalysis;
use App\Models\Analysis;
use App\Services\AnalysisService;
use App\Services\AuditService;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

class AnalysisController extends BaseController
{
    public function index(Request $request, AnalysisService $analysisService)
    {
        $filters = $request->only(['status', 'source_id', 'from', 'to']);
        $perPage = $this->perPage($request);

        return $analysisService->index($this->authUser(), $filters)
            ->cursorPaginate($perPage)
            ->through(fn ($a) => new AnalysisResource($a));
    }

    public function store(StoreAnalysisRequest $request, AnalysisService $analysisService, AuditService $auditService)
    {
        $this->authorizeOr404('create', Analysis::class);

        $analysis = $analysisService->store($this->authUser(), $request->validated());

        ProcessAnalysis::dispatch($analysis->id);

        $auditService->write($this->authUser(), 'analysis.created', Analysis::class, $analysis->id, $request);

        return response()->json(new AnalysisResource($analysis->fresh()->load(['source', 'config'])), 202);
    }

    public function show(Request $request, Analysis $analysis, AnalysisService $analysisService, AuditService $auditService)
    {
        $this->authorizeOr404('view', $analysis);

        $auditService->write($this->authUser(), 'analysis.viewed', Analysis::class, $analysis->id, $request);

        return new AnalysisResource($analysis->load(['source', 'config']));
    }

    public function update(UpdateAnalysisRequest $request, Analysis $analysis, AnalysisService $analysisService, AuditService $auditService)
    {
        $this->authorizeOr404('update', $analysis);

        try {
            $analysis = $analysisService->update($this->authUser(), $analysis, $request->validated());
        } catch (HttpResponseException $e) {
            throw $e;
        }

        $auditService->write($this->authUser(), 'analysis.updated', Analysis::class, $analysis->id, $request);

        return new AnalysisResource($analysis->load(['source', 'config']));
    }

    public function destroy(Analysis $analysis, AnalysisService $analysisService, AuditService $auditService, Request $request)
    {
        $this->authorizeOr404('delete', $analysis);

        try {
            $analysisService->destroy($this->authUser(), $analysis);
        } catch (HttpResponseException $e) {
            throw $e;
        }

        $auditService->write($this->authUser(), 'analysis.deleted', Analysis::class, $analysis->id, $request);

        return response()->json(null, 204);
    }

    public function retry(Request $request, Analysis $analysis, AnalysisService $analysisService, AuditService $auditService)
    {
        $this->authorizeOr404('update', $analysis);

        try {
            $analysis = $analysisService->retry($this->authUser(), $analysis);
        } catch (HttpResponseException $e) {
            throw $e;
        }

        $auditService->write($this->authUser(), 'analysis.retried', Analysis::class, $analysis->id, $request);

        return response()->json(new AnalysisResource($analysis->load(['source', 'config'])), 202);
    }
}

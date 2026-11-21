<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\StoreSourceRequest;
use App\Http\Requests\Api\V1\UpdateSourceRequest;
use App\Http\Resources\Api\V1\SourceResource;
use App\Http\Support\ApiProblem;
use App\Models\Source;
use App\Services\AuditService;
use App\Services\SourceService;
use Illuminate\Http\Request;

class SourceController extends BaseController
{
    public function index(Request $request, SourceService $sourceService)
    {
        $filters = $request->only(['search', 'type', 'from', 'to']);
        $perPage = $this->perPage($request);

        $query = $this->scopeOwned(Source::query());

        if (! empty($filters['search'])) {
            $query->where('name', 'like', '%'.$filters['search'].'%');
        }
        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }
        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }
        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return $query->latest()->cursorPaginate($perPage)->through(fn ($s) => new SourceResource($s));
    }

    public function store(StoreSourceRequest $request, SourceService $sourceService, AuditService $auditService)
    {
        $this->authorizeOr404('create', Source::class);

        $file = $request->file('file');

        try {
            $source = $sourceService->store($this->authUser(), $request->validated(), $file);
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            return ApiProblem::respond(
                422,
                'Unprocessable Entity',
                $e->getMessage(),
                'https://adoublee.api/problems/validation-error',
            );
        }

        $auditService->write($this->authUser(), 'source.created', Source::class, $source->id, $request);

        return response()->json(new SourceResource($source), 201);
    }

    public function show(Request $request, Source $source, SourceService $sourceService, AuditService $auditService)
    {
        $this->authorizeOr404('view', $source);

        $auditService->write($this->authUser(), 'source.viewed', Source::class, $source->id, $request);

        return new SourceResource($source);
    }

    public function update(UpdateSourceRequest $request, Source $source, SourceService $sourceService, AuditService $auditService)
    {
        $this->authorizeOr404('update', $source);

        $sourceService->rename($source, $request->validated()['name']);

        $auditService->write($this->authUser(), 'source.updated', Source::class, $source->id, $request);

        return new SourceResource($source->fresh());
    }

    public function destroy(Source $source, SourceService $sourceService, AuditService $auditService, Request $request)
    {
        $this->authorizeOr404('delete', $source);

        try {
            $sourceService->destroy($source);
        } catch (\RuntimeException $e) {
            return response()->json([
                'type' => 'about:blank',
                'title' => 'Conflict',
                'status' => 409,
                'detail' => $e->getMessage(),
            ], 409, ['Content-Type' => 'application/problem+json']);
        }

        $auditService->write($this->authUser(), 'source.deleted', Source::class, $source->id, $request);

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

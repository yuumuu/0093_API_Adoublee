<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\SourceException;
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
    public function index(Request $request)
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
        } catch (SourceException $e) {
            return ApiProblem::respond(
                422,
                'Unprocessable Entity',
                $e->getMessage(),
                'https://adoublee.api/problems/validation-error',
                code: $e->errorCode,
            );
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            return ApiProblem::respond(
                422,
                'Unprocessable Entity',
                $e->getMessage(),
                'https://adoublee.api/problems/validation-error',
                code: 'VALIDATION_FAILED',
            );
        }

        $auditService->write($this->authUser(), 'source.created', Source::class, $source->id, $request);

        return response()->json(new SourceResource($source), 201);
    }

    public function show(Request $request, Source $source, AuditService $auditService)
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
            return ApiProblem::respond(409, 'Conflict', $e->getMessage(), code: 'CONFLICT');
        }

        $auditService->write($this->authUser(), 'source.deleted', Source::class, $source->id, $request);

        return response()->json(null, 204);
    }
}

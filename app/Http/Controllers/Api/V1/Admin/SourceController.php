<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Resources\Api\V1\SourceResource;
use App\Models\Source;
use App\Services\AuditService;
use App\Services\SourceService;
use Illuminate\Http\Request;

class SourceController extends BaseController
{
    public function index(Request $request, SourceService $sourceService)
    {
        $filters = $request->only(['user_id', 'search', 'type', 'from', 'to']);
        $perPage = $this->perPage($request);

        $query = Source::query();

        if (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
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

    public function show(Request $request, Source $source, AuditService $auditService)
    {
        $auditService->write($this->authUser(), 'admin.source.viewed', Source::class, $source->id, $request);

        return new SourceResource($source);
    }

    public function update(Request $request, Source $source, SourceService $sourceService, AuditService $auditService)
    {
        $validated = $request->validate(['name' => ['required', 'string', 'max:255']]);

        $sourceService->rename($source, $validated['name']);

        $auditService->write($this->authUser(), 'admin.source.updated', Source::class, $source->id, $request);

        return new SourceResource($source->fresh());
    }

    public function destroy(Source $source, SourceService $sourceService, AuditService $auditService, Request $request)
    {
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

        $auditService->write($this->authUser(), 'admin.source.deleted', Source::class, $source->id, $request);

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

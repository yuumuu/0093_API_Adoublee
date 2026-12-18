<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Resources\Api\V1\AuditLogResource;
use App\Services\AuditService;
use Illuminate\Http\Request;

class AuditLogController extends BaseController
{
    public function index(Request $request, AuditService $auditService)
    {
        $filters = $request->only(['action', 'actor_id', 'from', 'to']);
        $perPage = $this->perPage($request);

        return $auditService->index($filters)
            ->cursorPaginate($perPage)
            ->through(fn ($log) => new AuditLogResource($log));
    }
}

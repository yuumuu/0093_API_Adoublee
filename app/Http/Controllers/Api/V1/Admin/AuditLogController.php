<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\BaseController;
use App\Services\AuditService;
use Illuminate\Http\Request;

class AuditLogController extends BaseController
{
    public function index(Request $request, AuditService $auditService)
    {
        $filters = $request->only(['action', 'actor_id']);
        $perPage = $this->perPage($request);

        return $auditService->index($filters)
            ->cursorPaginate($perPage);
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

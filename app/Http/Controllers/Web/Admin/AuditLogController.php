<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request, AuditService $auditService): Response
    {
        $actionFilter = (string) $request->query('action', '');

        $logs = $auditService->index([
            'action' => $actionFilter,
        ])
            ->with('actor:id,email')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'actor_id' => $log->actor_id,
                'actor_email' => $log->actor?->email ?? 'Guest / System',
                'action' => $log->action,
                'target_type' => class_basename($log->target_type),
                'target_id' => (int) $log->target_id,
                'ip' => $log->ip,
                'created_at' => $log->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Admin/AuditLogs', [
            'logs' => $logs,
            'filters' => [
                'action' => $actionFilter,
            ],
        ]);
    }
}

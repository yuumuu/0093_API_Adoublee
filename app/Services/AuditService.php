<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class AuditService
{
    public function write(?User $actor, string $action, string $targetType, int $targetId, Request $request): void
    {
        AuditLog::create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'ip' => $request->ip(),
            'created_at' => now(),
        ]);
    }

    public function index(array $filters): Builder
    {
        $query = AuditLog::with('actor');

        if (! empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }
        if (! empty($filters['actor_id'])) {
            $query->where('actor_id', $filters['actor_id']);
        }

        return $query->latest();
    }
}

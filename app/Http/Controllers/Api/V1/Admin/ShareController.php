<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Resources\Api\V1\ShareResource;
use App\Models\Share;
use App\Services\AuditService;
use App\Services\ShareService;
use Illuminate\Http\Request;

class ShareController extends BaseController
{
    public function index(Request $request, ShareService $shareService)
    {
        $filters = $request->only(['user_id', 'search', 'status']);
        $perPage = $this->perPage($request);

        $query = Share::query()->with('report');

        if (! empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }
        if (! empty($filters['search'])) {
            $query->whereHas('report', fn ($q) => $q->where('title', 'like', '%'.$filters['search'].'%'));
        }
        if (! empty($filters['status'])) {
            $query->where(function ($q) use ($filters) {
                $now = now();
                foreach (explode(',', $filters['status']) as $status) {
                    $status = trim($status);
                    if ($status === 'active') {
                        $q->orWhere(function ($q2) use ($now) {
                            $q2->whereNull('revoked_at')->where('expires_at', '>', $now);
                        });
                    } elseif ($status === 'expired') {
                        $q->orWhere('expires_at', '<=', $now);
                    } elseif ($status === 'revoked') {
                        $q->orWhereNotNull('revoked_at');
                    }
                }
            });
        }

        return $query->latest()->cursorPaginate($perPage)->through(fn ($s) => new ShareResource($s));
    }

    public function show(Request $request, Share $share, AuditService $auditService)
    {
        $auditService->write($this->authUser(), 'admin.share.viewed', Share::class, $share->id, $request);

        return new ShareResource($share->load('report'));
    }

    public function update(Request $request, Share $share, ShareService $shareService, AuditService $auditService)
    {
        $validated = $request->validate([
            'expires_in_days' => ['required', 'integer', 'in:1,7,30'],
        ]);

        $share = $shareService->update($share, $validated);

        $auditService->write($this->authUser(), 'admin.share.updated', Share::class, $share->id, $request);

        return new ShareResource($share);
    }

    public function revoke(Request $request, Share $share, ShareService $shareService, AuditService $auditService)
    {
        $share = $shareService->revoke($share);

        $auditService->write($this->authUser(), 'admin.share.revoked', Share::class, $share->id, $request);

        return new ShareResource($share);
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

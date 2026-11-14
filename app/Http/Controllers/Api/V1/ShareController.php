<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\StoreShareRequest;
use App\Http\Requests\Api\V1\UpdateShareRequest;
use App\Http\Resources\Api\V1\ShareResource;
use App\Models\Share;
use App\Services\AuditService;
use App\Services\ShareService;
use Illuminate\Http\Request;

class ShareController extends BaseController
{
    public function index(Request $request, ShareService $shareService)
    {
        $filters = $request->only(['search', 'status']);
        $perPage = $this->perPage($request);

        return $shareService->index($this->authUser(), $filters)
            ->cursorPaginate($perPage)
            ->through(fn ($s) => new ShareResource($s));
    }

    public function store(StoreShareRequest $request, ShareService $shareService, AuditService $auditService)
    {
        $this->authorizeOr404('create', Share::class);

        $result = $shareService->store($this->authUser(), $request->validated());

        $auditService->write($this->authUser(), 'share.created', Share::class, $result['share']->id, $request);

        return response()->json([
            'token' => $result['token'], // dikembalikan SEKALI, plain
            'url' => $result['url'],
            'expires_at' => $result['share']->expires_at,
            'share' => new ShareResource($result['share']),
        ], 201);
    }

    public function show(Request $request, Share $share, ShareService $shareService, AuditService $auditService)
    {
        $this->authorizeOr404('view', $share);

        $auditService->write($this->authUser(), 'share.viewed', Share::class, $share->id, $request);

        return new ShareResource($shareService->show($this->authUser(), $share));
    }

    public function update(UpdateShareRequest $request, Share $share, ShareService $shareService, AuditService $auditService)
    {
        $this->authorizeOr404('update', $share);

        $share = $shareService->update($share, $request->validated());

        $auditService->write($this->authUser(), 'share.updated', Share::class, $share->id, $request);

        return new ShareResource($share);
    }

    public function revoke(Request $request, Share $share, ShareService $shareService, AuditService $auditService)
    {
        $this->authorizeOr404('delete', $share);

        $share = $shareService->revoke($share);

        $auditService->write($this->authUser(), 'share.revoked', Share::class, $share->id, $request);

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

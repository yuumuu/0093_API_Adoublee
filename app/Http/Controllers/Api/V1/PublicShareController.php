<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\ReportGroupResource;
use App\Services\ShareService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicShareController extends BaseController
{
    public function show(Request $request, string $token, ShareService $shareService): JsonResponse
    {
        $data = $shareService->publicShow($token);

        return response()->json($data);
    }

    public function groups(Request $request, string $token, ShareService $shareService)
    {
        $perPage = $this->perPage($request);

        return $shareService->publicGroups($token, $perPage)
            ->through(fn ($g) => new ReportGroupResource($g));
    }
}

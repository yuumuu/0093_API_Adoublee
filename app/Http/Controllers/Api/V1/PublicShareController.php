<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\ShareService;
use Illuminate\Http\Request;

class PublicShareController extends BaseController
{
    public function show(Request $request, string $token, ShareService $shareService)
    {
        $data = $shareService->publicShow($token);

        return response()->json($data);
    }
}

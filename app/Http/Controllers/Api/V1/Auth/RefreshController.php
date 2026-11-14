<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Requests\Api\V1\Auth\RefreshRequest;
use App\Http\Resources\Api\V1\AuthResource;
use App\Services\AuthService;

class RefreshController extends BaseController
{
    public function store(RefreshRequest $request, AuthService $authService)
    {
        $result = $authService->refresh($request->validated()['refresh_token']);

        return response()->json(new AuthResource([
            'access_token' => $result['access_token'],
            'refresh_token' => $result['refresh_token'],
            'expires_in' => $result['expires_in'],
        ]));
    }
}

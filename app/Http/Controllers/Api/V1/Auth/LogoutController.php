<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\V1\BaseController;
use App\Services\AuthService;
use Illuminate\Http\Request;

class LogoutController extends BaseController
{
    public function destroy(Request $request, AuthService $authService)
    {
        $authService->logout($this->authUser(), $request->bearerToken());

        return response()->json(null, 204);
    }
}

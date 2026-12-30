<?php

namespace App\Http\Middleware;

use App\Http\Support\ApiProblem;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::guard('jwt')->check()) {
            return ApiProblem::respond(
                401,
                'Not authenticated',
                'A valid JWT access token is required.',
                'https://adoublee.api/problems/not-authenticated',
                code: 'AUTH_FAILED',
            );
        }

        Auth::shouldUse('jwt');

        return $next($request);
    }
}

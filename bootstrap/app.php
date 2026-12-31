<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureApiAuthenticated;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Support\ApiProblem;
use App\Providers\AuthServiceProvider;
use App\Providers\JwtServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders([
        AuthServiceProvider::class,
        JwtServiceProvider::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'jwt.auth' => EnsureApiAuthenticated::class,
            'jwt.admin' => EnsureAdmin::class,
        ]);
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);
    })
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*')) {
                $errors = $e->errors();
                $firstError = collect($errors)->flatten()->first() ?? 'Data yang dikirim tidak valid.';
                $failed = $e->validator->failed();

                $code = 'VALIDATION_FAILED';
                if (array_key_exists('ai_consent', $errors)) {
                    $code = 'AI_CONSENT_REQUIRED';
                } elseif (isset($failed['file']['Max'])) {
                    $code = 'SOURCE_LIMIT';
                }

                return ApiProblem::respond(
                    422,
                    'Unprocessable Entity',
                    $firstError,
                    'https://adoublee.api/problems/validation-error',
                    code: $code,
                );
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiProblem::respond(
                    404,
                    'Not Found',
                    'Resource tidak ditemukan.',
                    'https://adoublee.api/problems/not-found',
                );
            }
        });

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                return ApiProblem::respond(
                    405,
                    'Method Not Allowed',
                    'Metode HTTP tidak diizinkan untuk endpoint ini.',
                    'https://adoublee.api/problems/method-not-allowed',
                );
            }
        });

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($request->is('api/*')) {
                $status = $e->getStatusCode();
                $title = $status === 429 ? 'Too Many Requests' : ($e->getMessage() ?: 'HTTP Error');

                return ApiProblem::respond(
                    $status,
                    $title,
                    $e->getMessage() ?: $title,
                    'about:blank',
                    null,
                    $e->getHeaders(),
                );
            }
        });
    })->create();

<?php

use App\Http\Controllers\Api\V1\Admin\AnalysisController as AdminAnalysisController;
use App\Http\Controllers\Api\V1\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Api\V1\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Api\V1\Admin\ShareController as AdminShareController;
use App\Http\Controllers\Api\V1\Admin\SourceController as AdminSourceController;
use App\Http\Controllers\Api\V1\Admin\UserController as AdminUserController;
use App\Http\Controllers\Api\V1\AnalysisController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\MeController;
use App\Http\Controllers\Api\V1\Auth\RefreshController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\ConfigController;
use App\Http\Controllers\Api\V1\HistoryController;
use App\Http\Controllers\Api\V1\PublicShareController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\ShareController;
use App\Http\Controllers\Api\V1\SourceController;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('/', fn () => response()->json([
        'name' => 'Adoublee API',
        'version' => 'v1',
        'status' => 'ok',
        'documentation' => '/openapi.yaml',
        'timestamp' => now()->toIso8601String(),
    ]))->name('index');

    // ---- Auth (tidak perlu autentikasi) ----
    Route::post('auth/register', [RegisterController::class, 'store'])->name('auth.register');
    Route::post('auth/login', [LoginController::class, 'store'])
        ->name('auth.login')
        ->middleware('throttle:auth.login');
    Route::post('auth/refresh', [RefreshController::class, 'store'])->name('auth.refresh');

    // ---- Auth (butuh access token) ----
    Route::middleware('jwt.auth')->group(function () {
        Route::post('auth/logout', [LogoutController::class, 'destroy'])->name('auth.logout');

        Route::get('me', [MeController::class, 'show'])->name('me.show');
        Route::patch('me', [MeController::class, 'update'])->name('me.update');
        Route::delete('me', [MeController::class, 'destroy'])->name('me.destroy');
        Route::post('me/password', [MeController::class, 'updatePassword'])->name('me.password');

        Route::get('history', [HistoryController::class, 'index'])->name('history.index');
        Route::delete('history/{analysis}', [HistoryController::class, 'destroy'])->name('history.destroy');

        Route::apiResource('sources', SourceController::class);
        Route::apiResource('configs', ConfigController::class);
        Route::apiResource('analyses', AnalysisController::class);
        Route::post('analyses/{analysis}/retry', [AnalysisController::class, 'retry'])->name('analyses.retry');

        Route::apiResource('reports', ReportController::class)->only(['index', 'show', 'update', 'destroy']);
        Route::get('reports/{report}/groups', [ReportController::class, 'groups'])->name('reports.groups');
        Route::get('reports/{report}/export', [ReportController::class, 'export'])->name('reports.export');

        Route::apiResource('shares', ShareController::class)->only(['index', 'store', 'show', 'update']);
        Route::post('shares/{share}/revoke', [ShareController::class, 'revoke'])->name('shares.revoke');
    });

    // ---- Admin (role admin) ----
    Route::middleware('jwt.admin')->group(function () {
        Route::apiResource('admin/users', AdminUserController::class)->names('admin.users');
        Route::post('admin/users/{user}/toggle-active', [AdminUserController::class, 'toggleActive'])->name('admin.users.toggle-active');
        Route::apiResource('admin/sources', AdminSourceController::class)->only(['index', 'show', 'update', 'destroy'])->names('admin.sources');
        Route::apiResource('admin/analyses', AdminAnalysisController::class)->only(['index', 'show', 'update', 'destroy'])->names('admin.analyses');
        Route::apiResource('admin/reports', AdminReportController::class)->only(['index', 'show', 'update', 'destroy'])->names('admin.reports');
        Route::apiResource('admin/shares', AdminShareController::class)->only(['index', 'show', 'update', 'destroy'])->names('admin.shares');
        Route::post('admin/shares/{share}/revoke', [AdminShareController::class, 'revoke'])->name('admin.shares.revoke');
        Route::get('admin/audit-logs', [AdminAuditLogController::class, 'index'])->name('admin.audit-logs.index');
    });

    // ---- Publik (tanpa autentikasi, rate limit per IP) ----
    Route::get('public/shares/{token}', [PublicShareController::class, 'show'])
        ->name('public.shares.show')
        ->middleware('throttle:public.shares');
    Route::get('public/shares/{token}/groups', [PublicShareController::class, 'groups'])
        ->name('public.shares.groups')
        ->middleware('throttle:public.shares');
});

// ---- Rate limiters ----
RateLimiter::for('public.shares', function (Request $request) {
    return [
        Limit::perMinute((int) config('adoublee.public_share_rate_limit', 60))->by($request->ip()),
    ];
});

RateLimiter::for('auth.login', function (Request $request) {
    return [
        Limit::perMinute(20)->by($request->ip()),
    ];
});

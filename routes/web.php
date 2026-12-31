<?php

use App\Http\Controllers\Web\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Web\Admin\ResourceController as AdminResourceController;
use App\Http\Controllers\Web\Admin\UserController as AdminUserController;
use App\Http\Controllers\Web\AnalysisController;
use App\Http\Controllers\Web\ConfigController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\PublicShareController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\ShareController;
use App\Http\Controllers\Web\SourceController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('shares/{token}', [PublicShareController::class, 'show'])->name('public.share');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('sources', [SourceController::class, 'index'])->name('sources.index');
    Route::post('sources', [SourceController::class, 'store'])->name('sources.store');
    Route::patch('sources/{source}', [SourceController::class, 'update'])->name('sources.update');
    Route::delete('sources/{source}', [SourceController::class, 'destroy'])->name('sources.destroy');

    Route::get('configs', [ConfigController::class, 'index'])->name('configs.index');
    Route::post('configs', [ConfigController::class, 'store'])->name('configs.store');
    Route::patch('configs/{config}', [ConfigController::class, 'update'])->name('configs.update');
    Route::delete('configs/{config}', [ConfigController::class, 'destroy'])->name('configs.destroy');

    Route::get('analyses', [AnalysisController::class, 'index'])->name('analyses.index');
    Route::post('analyses', [AnalysisController::class, 'store'])->name('analyses.store');
    Route::get('analyses/{analysis}', [AnalysisController::class, 'show'])->name('analyses.show');
    Route::patch('analyses/{analysis}', [AnalysisController::class, 'update'])->name('analyses.update');
    Route::post('analyses/{analysis}/retry', [AnalysisController::class, 'retry'])->name('analyses.retry');
    Route::delete('analyses/{analysis}', [AnalysisController::class, 'destroy'])->name('analyses.destroy');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::patch('reports/{report}', [ReportController::class, 'update'])->name('reports.update');
    Route::get('reports/{report}/export', [ReportController::class, 'export'])->name('reports.export');
    Route::delete('reports/{report}', [ReportController::class, 'destroy'])->name('reports.destroy');

    Route::get('shares', [ShareController::class, 'index'])->name('shares.index');
    Route::post('shares', [ShareController::class, 'store'])->name('shares.store');
    Route::patch('shares/{share}', [ShareController::class, 'update'])->name('shares.update');
    Route::post('shares/{share}/revoke', [ShareController::class, 'revoke'])->name('shares.revoke');

    Route::middleware('can:admin.access')->prefix('admin')->name('admin.')->group(function () {
        Route::get('users', [AdminUserController::class, 'index'])->name('users');
        Route::post('users', [AdminUserController::class, 'store'])->name('users.store');
        Route::post('users/{user}/toggle-active', [AdminUserController::class, 'toggleActive'])->name('users.toggle-active');
        Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');

        Route::get('resources', [AdminResourceController::class, 'index'])->name('resources');
        Route::post('resources/shares/{share}/revoke', [AdminResourceController::class, 'revokeShare'])->name('resources.shares.revoke');
        Route::delete('resources/{tab}/{id}', [AdminResourceController::class, 'destroy'])->name('resources.destroy');

        Route::get('audit-logs', [AdminAuditLogController::class, 'index'])->name('audit-logs');
    });
});

require __DIR__.'/settings.php';

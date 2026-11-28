<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::livewire('shares/{token}', 'pages::public.share')->name('public.share');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
    Route::livewire('sources', 'pages::sources.index')->name('sources.index');
    Route::livewire('configs', 'pages::configs.index')->name('configs.index');
    Route::livewire('analyses', 'pages::analyses.index')->name('analyses.index');
    Route::livewire('analyses/{analysis}', 'pages::analyses.show')->name('analyses.show');
    Route::livewire('reports', 'pages::reports.index')->name('reports.index');
    Route::livewire('reports/{report}', 'pages::reports.show')->name('reports.show');
    Route::livewire('shares', 'pages::shares.index')->name('shares.index');

    Route::middleware('can:admin.access')->prefix('admin')->name('admin.')->group(function () {
        Route::livewire('users', 'pages::admin.users')->name('users');
        Route::livewire('resources', 'pages::admin.resources')->name('resources');
        Route::livewire('audit-logs', 'pages::admin.audit-logs')->name('audit-logs');
    });
});

require __DIR__.'/settings.php';

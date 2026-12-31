<?php

use App\Http\Controllers\Web\Settings\AppearanceController;
use App\Http\Controllers\Web\Settings\ProfileController;
use App\Http\Controllers\Web\Settings\SecurityController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('settings/appearance', [AppearanceController::class, 'edit'])->name('appearance.edit');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(['password.confirm'])
        ->name('security.edit');
    Route::put('settings/password', [SecurityController::class, 'updatePassword'])
        ->middleware(['password.confirm'])
        ->name('settings.password.update');
    Route::delete('settings/passkeys/{passkey}', [SecurityController::class, 'destroyPasskey'])
        ->middleware(['password.confirm'])
        ->name('settings.passkeys.destroy');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');

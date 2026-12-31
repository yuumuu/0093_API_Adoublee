<?php

namespace App\Http\Controllers\Web\Settings;

use App\Concerns\PasswordValidationRules;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Actions\DeletePasskey;

class SecurityController extends Controller
{
    use PasswordValidationRules;

    public function edit(Request $request, DisableTwoFactorAuthentication $disableTwoFactorAuthentication): Response
    {
        $user = $request->user();

        $canManageTwoFactor = Features::canManageTwoFactorAuthentication();
        $twoFactorEnabled = false;
        $requiresConfirmation = false;

        if ($canManageTwoFactor) {
            if (Fortify::confirmsTwoFactorAuthentication() && is_null($user->two_factor_confirmed_at)) {
                $disableTwoFactorAuthentication($user);
            }

            $twoFactorEnabled = $user->hasEnabledTwoFactorAuthentication();
            $requiresConfirmation = Features::optionEnabled(Features::twoFactorAuthentication(), 'confirm');
        }

        $canManagePasskeys = Features::canManagePasskeys();
        $passkeys = [];

        if ($canManagePasskeys) {
            $passkeys = $user->passkeys()
                ->select(['id', 'name', 'credential', 'created_at', 'last_used_at'])
                ->latest()
                ->get()
                ->map(fn ($passkey) => [
                    'id' => $passkey->id,
                    'name' => $passkey->name,
                    'authenticator' => $passkey->authenticator,
                    'created_at_diff' => $passkey->created_at->diffForHumans(),
                    'last_used_at_diff' => $passkey->last_used_at?->diffForHumans(),
                ])
                ->values()
                ->all();
        }

        return Inertia::render('Settings/Security', [
            'canManageTwoFactor' => $canManageTwoFactor,
            'twoFactorEnabled' => $twoFactorEnabled,
            'requiresConfirmation' => $requiresConfirmation,
            'canManagePasskeys' => $canManagePasskeys,
            'passkeys' => $passkeys,
            'sectionLabels' => [
                'password' => 'Update password',
                'twoFactor' => $canManageTwoFactor ? 'Two-factor authentication' : null,
                'twoFactorAction' => $canManageTwoFactor ? ($twoFactorEnabled ? 'Disable 2FA' : 'Enable 2FA') : null,
                'passkeys' => $canManagePasskeys ? 'Passkeys' : null,
                'passkeysEmpty' => $canManagePasskeys && count($passkeys) === 0 ? 'No passkeys yet' : null,
            ],
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => $this->currentPasswordRules(),
            'password' => $this->passwordRules(),
        ]);

        $request->user()->update([
            'password' => $validated['password'],
        ]);

        return back()->with('success', 'Kata sandi berhasil diperbarui.');
    }

    public function destroyPasskey(Request $request, int $passkey, DeletePasskey $deletePasskey): RedirectResponse
    {
        $model = $request->user()->passkeys()->findOrFail($passkey);

        $deletePasskey($request->user(), $model);

        return back()->with('success', 'Passkey berhasil dihapus.');
    }
}

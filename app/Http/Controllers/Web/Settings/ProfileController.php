<?php

namespace App\Http\Controllers\Web\Settings;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Http\Controllers\Controller;
use App\Models\Analysis;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    use PasswordValidationRules;
    use ProfileValidationRules;

    public function edit(Request $request): Response
    {
        $user = $request->user();
        $mustVerifyEmail = $user instanceof MustVerifyEmail;

        return Inertia::render('Settings/Profile', [
            'mustVerifyEmail' => $mustVerifyEmail,
            'hasUnverifiedEmail' => $mustVerifyEmail && ! $user->hasVerifiedEmail(),
            'canDeleteAccount' => ! $mustVerifyEmail || $user->hasVerifiedEmail(),
            'hasActiveAnalyses' => Analysis::where('user_id', $user->id)->queuedOrProcessing()->exists(),
            'joinedAt' => $user->created_at?->toIso8601String(),
            'status' => session('status'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (config('fortify.lowercase_usernames')) {
            $request->merge([
                'email' => Str::lower((string) $request->input('email')),
            ]);
        }

        $validated = $request->validate($this->profileRules($user->id));

        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        return back()->with('success', 'Profil berhasil diperbarui.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        $user = $request->user();

        if (Analysis::where('user_id', $user->id)->queuedOrProcessing()->exists()) {
            return back()->withErrors([
                'password' => 'Akun tidak dapat dihapus saat masih ada pemeriksaan data yang sedang menunggu atau diproses.',
            ]);
        }

        Auth::guard('web')->logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

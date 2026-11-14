<?php

namespace App\Services;

use App\Models\User;
use App\Models\RefreshToken;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthService
{
    public function register(array $data): array
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'user',
            'is_active' => true,
        ]);

        return $this->issueTokens($user);
    }

    public function login(array $data, string $ip): array
    {
        $decay = (int) config('adoublee.login_failure_decay_minutes', 15);
        $limit = (int) config('adoublee.login_failure_limit', 5);
        $email = strtolower($data['email'] ?? '');

        $emailFailures = (int) Cache::get('auth.login.failures:email:'.$email, 0);
        $ipFailures = (int) Cache::get('auth.login.failures:ip:'.$ip, 0);

        if ($emailFailures >= $limit || $ipFailures >= $limit) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response()->json([
                    'type' => 'about:blank',
                    'title' => 'Too many requests',
                    'status' => 429,
                    'detail' => 'Terlalu banyak percobaan login gagal. Coba lagi nanti.',
                ], 429, ['Content-Type' => 'application/problem+json'])
            );
        }

        $user = User::where('email', $data['email'])->first();

        $passwordOk = $user && Hash::check($data['password'], $user->password);

        if (! $passwordOk || ! $user->isActive()) {
            Cache::increment('auth.login.failures:email:'.$email);
            Cache::put('auth.login.failures:email:'.$email, $emailFailures + 1, now()->addMinutes($decay));
            Cache::increment('auth.login.failures:ip:'.$ip);
            Cache::put('auth.login.failures:ip:'.$ip, $ipFailures + 1, now()->addMinutes($decay));

            $this->recordFailure($user?->id, $ip, $email);

            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response()->json([
                    'type' => 'about:blank',
                    'title' => 'Not authenticated',
                    'status' => 401,
                    'detail' => 'Email atau password salah.',
                ], 401, ['Content-Type' => 'application/problem+json'])
            );
        }

        $this->clearFailures($ip, $email);

        return $this->issueTokens($user);
    }

    public function refresh(string $refreshToken): array
    {
        $tokenHash = hash('sha256', $refreshToken);
        $refreshTokenRecord = RefreshToken::where('token_hash', $tokenHash)->first();

        if (! $refreshTokenRecord || ! $refreshTokenRecord->isValid()) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response()->json([
                    'type' => 'about:blank',
                    'title' => 'Not authenticated',
                    'status' => 401,
                    'detail' => 'Refresh token tidak valid atau telah dicabut.',
                ], 401, ['Content-Type' => 'application/problem+json'])
            );
        }

        $user = $refreshTokenRecord->user;
        if (! $user || ! $user->isActive()) {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                response()->json([
                    'type' => 'about:blank',
                    'title' => 'Not authenticated',
                    'status' => 401,
                    'detail' => 'Aktivasi akun tidak aktif.',
                ], 401, ['Content-Type' => 'application/problem+json'])
            );
        }

        // Rotasi: cabut token lama, buat baru.
        $refreshTokenRecord->update(['revoked_at' => now()]);

        return $this->issueTokens($user);
    }

    public function logout(User $user): void
    {
        $token = Auth::guard('jwt')->user() ? null : null;
        // Revoke all refresh tokens of the user (logout dari semua perangkat).
        $user->refreshTokens()->update(['revoked_at' => now()]);
    }

    public function revokeRefreshToken(User $user, string $refreshToken): void
    {
        $tokenHash = hash('sha256', $refreshToken);
        $user->refreshTokens()->where('token_hash', $tokenHash)->update(['revoked_at' => now()]);
    }

    protected function issueTokens(User $user): array
    {
        $accessTtlMinutes = (int) config('jwt.access_ttl_minutes', 15);
        $refreshTtlDays = (int) config('jwt.refresh_ttl_days', 30);

        $jwt = app(\App\Services\JwtService::class);
        $accessToken = $jwt->encode([
            'sub' => $user->id,
            'role' => $user->role,
        ]);

        $refreshToken = (string) Str::random(64);
        $refreshTokenHash = hash('sha256', $refreshToken);

        RefreshToken::create([
            'user_id' => $user->id,
            'token_hash' => $refreshTokenHash,
            'expires_at' => now()->addDays($refreshTtlDays),
            'revoked_at' => null,
        ]);

        return [
            'user' => $user,
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_in' => $accessTtlMinutes * 60,
        ];
    }

    protected function recordFailure(?int $userId, string $ip, string $email): void
    {
        \App\Models\AuditLog::create([
            'actor_id' => $userId,
            'action' => 'login.failed',
            'target_type' => 'App\Models\User',
            'target_id' => $userId ?? 0,
            'ip' => $ip,
        ]);

        $decay = (int) config('auth.login_failure_decay_minutes', 15);
        Cache::put('auth.login.failures:ip:'.$ip, 1, now()->addMinutes($decay));
        if ($email) {
            Cache::put('auth.login.failures:email:'.strtolower($email), 1, now()->addMinutes($decay));
        }
    }

    protected function clearFailures(string $ip, string $email): void
    {
        Cache::forget('auth.login.failures:ip:'.$ip);
        if ($email) {
            Cache::forget('auth.login.failures:email:'.strtolower($email));
        }
    }
}

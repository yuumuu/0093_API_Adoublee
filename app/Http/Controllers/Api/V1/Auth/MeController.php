<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Requests\Api\V1\Auth\DeleteMeRequest;
use App\Http\Requests\Api\V1\Auth\UpdateMeRequest;
use App\Http\Requests\Api\V1\Auth\UpdatePasswordRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Http\Support\ApiProblem;
use App\Models\Analysis;
use App\Models\Source;
use App\Services\AuditService;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class MeController extends BaseController
{
    public function show(Request $request)
    {
        return new UserResource($this->authUser());
    }

    public function update(UpdateMeRequest $request)
    {
        $user = $this->authUser();
        $validated = $request->validated();
        $user->update(['name' => $validated['name'] ?? $user->name]);

        return new UserResource($user);
    }

    public function updatePassword(UpdatePasswordRequest $request, AuditService $auditService): JsonResponse
    {
        $user = $this->authUser();
        $validated = $request->validated();

        if (! Hash::check((string) $validated['current_password'], (string) $user->password)) {
            return ApiProblem::respond(
                422,
                'Unprocessable Entity',
                'Kata sandi saat ini tidak sesuai.',
                'https://adoublee.api/problems/validation-error',
                code: 'VALIDATION_FAILED',
            );
        }

        $user->update(['password' => Hash::make((string) $validated['password'])]);

        $tokensQuery = $user->refreshTokens()->whereNull('revoked_at');
        $currentRefreshToken = $validated['current_refresh_token'] ?? null;
        if (is_string($currentRefreshToken) && $currentRefreshToken !== '') {
            $tokensQuery->where('token_hash', '!=', hash('sha256', $currentRefreshToken));
        }
        $tokensQuery->update(['revoked_at' => now()]);

        $auditService->write($user, 'user.password_updated', $user::class, $user->id, $request);

        return response()->json(null, 204);
    }

    public function destroy(DeleteMeRequest $request, JwtService $jwtService): JsonResponse
    {
        $user = $this->authUser();
        $validated = $request->validated();

        if (! Hash::check((string) $validated['password'], (string) $user->password)) {
            return ApiProblem::respond(
                422,
                'Unprocessable Entity',
                'Kata sandi konfirmasi tidak sesuai.',
                'https://adoublee.api/problems/validation-error',
                code: 'VALIDATION_FAILED',
            );
        }

        $hasActiveAnalyses = Analysis::where('user_id', $user->id)->queuedOrProcessing()->exists();
        if ($hasActiveAnalyses) {
            return ApiProblem::respond(
                409,
                'Conflict',
                'Tidak dapat menghapus akun karena masih ada analisis yang sedang antre atau diproses.',
                'https://adoublee.api/problems/conflict',
                code: 'CONFLICT',
            );
        }

        $paths = Source::where('user_id', $user->id)
            ->whereNotNull('storage_path')
            ->pluck('storage_path');

        foreach ($paths as $path) {
            if (is_string($path) && $path !== '') {
                Storage::disk('private')->delete($path);
            }
        }

        $bearerToken = $request->bearerToken();
        if ($bearerToken) {
            $jwtService->blacklist($bearerToken);
        }

        $user->refreshTokens()->update(['revoked_at' => now()]);
        $user->delete();

        return response()->json(null, 204);
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Services\AuditService;
use App\Services\UserService;
use Illuminate\Http\Request;

class UserController extends BaseController
{
    public function index(Request $request, UserService $userService)
    {
        $filters = $request->only(['search', 'role', 'is_active']);
        $perPage = $this->perPage($request);

        return $userService->index($filters)
            ->cursorPaginate($perPage)
            ->through(fn ($u) => new UserResource($u));
    }

    public function show(Request $request, User $user, UserService $userService, AuditService $auditService)
    {
        $auditService->write($this->authUser(), 'admin.user.viewed', User::class, $user->id, $request);

        return new UserResource($userService->show($user));
    }

    public function store(Request $request, UserService $userService, AuditService $auditService)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['sometimes', 'in:admin,user'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $user = $userService->store($validated);

        $auditService->write($this->authUser(), 'admin.user.created', User::class, $user->id, $request);

        return response()->json(new UserResource($user), 201);
    }

    public function update(Request $request, User $user, UserService $userService, AuditService $auditService)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
            'role' => ['sometimes', 'in:admin,user'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $user = $userService->update($user, $validated);

        $auditService->write($this->authUser(), 'admin.user.updated', User::class, $user->id, $request);

        return new UserResource($user);
    }

    public function destroy(User $user, UserService $userService, AuditService $auditService, Request $request)
    {
        if ($this->authUser()->id === $user->id) {
            return response()->json([
                'type' => 'about:blank',
                'title' => 'Conflict',
                'status' => 409,
                'detail' => 'Tidak dapat menghapus akun sendiri.',
            ], 409, ['Content-Type' => 'application/problem+json']);
        }

        $userService->destroy($user);

        $auditService->write($this->authUser(), 'admin.user.deleted', User::class, $user->id, $request);

        return response()->json(null, 204);
    }

    public function toggleActive(Request $request, User $user, UserService $userService, AuditService $auditService)
    {
        if ($this->authUser()->id === $user->id) {
            return response()->json([
                'type' => 'about:blank',
                'title' => 'Conflict',
                'status' => 409,
                'detail' => 'Tidak dapat mengubah status akun sendiri.',
            ], 409, ['Content-Type' => 'application/problem+json']);
        }

        $user = $userService->toggleActive($user);

        $auditService->write($this->authUser(), 'admin.user.toggle_active', User::class, $user->id, $request);

        return new UserResource($user);
    }

    protected function perPage(Request $request): int
    {
        $perPage = (int) ($request->query('per_page', 20));
        if ($perPage < 1) {
            $perPage = 20;
        }
        if ($perPage > 50) {
            $perPage = 50;
        }

        return $perPage;
    }
}

<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Requests\Api\V1\Admin\StoreAdminUserRequest;
use App\Http\Requests\Api\V1\Admin\UpdateAdminUserRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Http\Support\ApiProblem;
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

    public function store(StoreAdminUserRequest $request, UserService $userService, AuditService $auditService)
    {
        $user = $userService->store($request->validated());

        $auditService->write($this->authUser(), 'admin.user.created', User::class, $user->id, $request);

        return response()->json(new UserResource($user), 201);
    }

    public function update(UpdateAdminUserRequest $request, User $user, UserService $userService, AuditService $auditService)
    {
        $user = $userService->update($user, $request->validated());

        $auditService->write($this->authUser(), 'admin.user.updated', User::class, $user->id, $request);

        return new UserResource($user);
    }

    public function destroy(User $user, UserService $userService, AuditService $auditService, Request $request)
    {
        if ($this->authUser()->id === $user->id) {
            return ApiProblem::respond(409, 'Conflict', 'Tidak dapat menghapus akun sendiri.', code: 'CONFLICT');
        }

        $userService->destroy($user);

        $auditService->write($this->authUser(), 'admin.user.deleted', User::class, $user->id, $request);

        return response()->json(null, 204);
    }

    public function toggleActive(Request $request, User $user, UserService $userService, AuditService $auditService)
    {
        if ($this->authUser()->id === $user->id) {
            return ApiProblem::respond(409, 'Conflict', 'Tidak dapat mengubah status akun sendiri.', code: 'CONFLICT');
        }

        $user = $userService->toggleActive($user);

        $auditService->write($this->authUser(), 'admin.user.toggle_active', User::class, $user->id, $request);

        return new UserResource($user);
    }
}

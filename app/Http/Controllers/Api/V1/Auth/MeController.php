<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Requests\Api\V1\Auth\UpdateMeRequest;
use App\Http\Resources\Api\V1\UserResource;
use Illuminate\Http\Request;

class MeController extends BaseController
{
    public function show(Request $request)
    {
        return new UserResource($this->authUser());
    }

    public function update(UpdateMeRequest $request, Request $input)
    {
        $user = $this->authUser();
        $validated = $input->validated();
        $user->update(['name' => $validated['name'] ?? $user->name]);

        return new UserResource($user);
    }
}

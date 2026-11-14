<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function view(?User $authUser, User $user): bool
    {
        return $authUser->isAdmin() || $authUser->id === $user->id;
    }

    public function create(?User $authUser): bool
    {
        return true; // registration is open to guests
    }

    public function update(?User $authUser, User $user): bool
    {
        return $authUser->isAdmin() || $authUser->id === $user->id;
    }

    public function delete(?User $authUser, User $user): bool
    {
        return $authUser->isAdmin();
    }
}

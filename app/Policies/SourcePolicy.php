<?php

namespace App\Policies;

use App\Models\Source;
use App\Models\User;

class SourcePolicy
{
    public function view(?User $authUser, Source $source): bool
    {
        return $authUser->isAdmin() || $authUser->id === $source->user_id;
    }

    public function create(?User $authUser): bool
    {
        return $authUser instanceof User && $authUser->isActive();
    }

    public function update(?User $authUser, Source $source): bool
    {
        return $authUser->isAdmin() || $authUser->id === $source->user_id;
    }

    public function delete(?User $authUser, Source $source): bool
    {
        return $authUser->isAdmin() || $authUser->id === $source->user_id;
    }
}

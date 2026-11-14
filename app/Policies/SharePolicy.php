<?php

namespace App\Policies;

use App\Models\Share;
use App\Models\User;

class SharePolicy
{
    public function view(?User $authUser, Share $share): bool
    {
        return $authUser->isAdmin() || $authUser->id === $share->user_id;
    }

    public function create(?User $authUser): bool
    {
        return $authUser instanceof User && $authUser->isActive();
    }

    public function update(?User $authUser, Share $share): bool
    {
        return $authUser->isAdmin() || $authUser->id === $share->user_id;
    }

    public function delete(?User $authUser, Share $share): bool
    {
        return $authUser->isAdmin() || $authUser->id === $share->user_id;
    }
}

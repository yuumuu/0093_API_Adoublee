<?php

namespace App\Policies;

use App\Models\Config;
use App\Models\User;

class ConfigPolicy
{
    public function view(?User $authUser, Config $config): bool
    {
        return $authUser->isAdmin() || $authUser->id === $config->user_id;
    }

    public function create(?User $authUser): bool
    {
        return $authUser instanceof User && $authUser->isActive();
    }

    public function update(?User $authUser, Config $config): bool
    {
        return $authUser->isAdmin() || $authUser->id === $config->user_id;
    }

    public function delete(?User $authUser, Config $config): bool
    {
        return $authUser->isAdmin() || $authUser->id === $config->user_id;
    }
}

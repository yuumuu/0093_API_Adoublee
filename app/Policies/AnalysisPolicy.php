<?php

namespace App\Policies;

use App\Models\Analysis;
use App\Models\User;

class AnalysisPolicy
{
    public function view(?User $authUser, Analysis $analysis): bool
    {
        return $authUser->isAdmin() || $authUser->id === $analysis->user_id;
    }

    public function create(?User $authUser): bool
    {
        return $authUser instanceof User && $authUser->isActive();
    }

    public function update(?User $authUser, Analysis $analysis): bool
    {
        return $authUser->isAdmin() || $authUser->id === $analysis->user_id;
    }

    public function delete(?User $authUser, Analysis $analysis): bool
    {
        return $authUser->isAdmin() || $authUser->id === $analysis->user_id;
    }
}

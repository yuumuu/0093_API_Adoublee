<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    public function view(?User $authUser, Report $report): bool
    {
        return $authUser->isAdmin() || $authUser->id === $report->user_id;
    }

    public function create(?User $authUser): bool
    {
        return false; // reports are created by the analysis job
    }

    public function update(?User $authUser, Report $report): bool
    {
        return $authUser->isAdmin() || $authUser->id === $report->user_id;
    }

    public function delete(?User $authUser, Report $report): bool
    {
        return $authUser->isAdmin() || $authUser->id === $report->user_id;
    }
}

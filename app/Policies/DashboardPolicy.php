<?php

namespace App\Policies;

use App\Models\User;

class DashboardPolicy
{
    /**
     * Only administrators can access the administrator dashboard.
     */
    public function viewAdministratorDashboard(User $user): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Only coaches with an associated coach profile can access
     * the coach dashboard.
     */
    public function viewCoachDashboard(User $user): bool
    {
        return $user->isCoach()
            && $user->coach()->exists();
    }
}

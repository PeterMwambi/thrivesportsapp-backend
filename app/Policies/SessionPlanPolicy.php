<?php

namespace App\Policies;

use App\Models\Group;
use App\Models\SessionPlan;
use App\Models\User;

class SessionPlanPolicy
{
    /**
     * Determine whether the user can view any session plans.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator()
            || ($user->isCoach() && $user->coach()->exists());
    }

    /**
     * Determine whether the user can view a session plan.
     */
    public function view(User $user, SessionPlan $sessionPlan): bool
    {
        if ($user->isAdministrator()) {
            return true;
        }

        $coach = $user->coach;

        return $user->isCoach()
            && $coach !== null
            && $sessionPlan->coach_id === $coach->id;
    }

    /**
     * Determine whether the user can create session plans.
     */
    public function create(User $user): bool
    {
        return $user->isAdministrator()
            || ($user->isCoach() && $user->coach()->exists());
    }

    /**
     * Determine whether the user can create a session plan
     * for the selected group.
     */
    public function createForGroup(User $user, Group $group): bool
    {
        if ($user->isAdministrator()) {
            return true;
        }

        $coach = $user->coach;

        return $user->isCoach()
            && $coach !== null
            && $group->coaches()
            ->whereKey($coach->id)
            ->exists();
    }

    /**
     * Determine whether the user can update a session plan.
     */
    public function update(User $user, SessionPlan $sessionPlan): bool
    {
        return $this->view($user, $sessionPlan);
    }

    /**
     * Determine whether the user can delete a session plan.
     */
    public function delete(User $user, SessionPlan $sessionPlan): bool
    {
        return $this->view($user, $sessionPlan);
    }

    /**
     * Determine whether the user can restore a session plan.
     */
    public function restore(User $user, SessionPlan $sessionPlan): bool
    {
        return $this->view($user, $sessionPlan);
    }

    /**
     * Determine whether the user can permanently delete a session plan.
     */
    public function forceDelete(User $user, SessionPlan $sessionPlan): bool
    {
        return $user->isAdministrator();
    }
}

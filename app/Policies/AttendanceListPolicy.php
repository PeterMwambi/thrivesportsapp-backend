<?php

namespace App\Policies;

use App\Models\AttendanceList;
use App\Models\User;

class AttendanceListPolicy
{
    /**
     * Determine whether the user can view any attendance lists.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator()
            || ($user->isCoach() && $user->coach()->exists());
    }

    /**
     * Determine whether the user can view an attendance list.
     */
    public function view(User $user, AttendanceList $attendanceList): bool
    {
        if ($user->isAdministrator()) {
            return true;
        }

        $coach = $user->coach;

        return $user->isCoach()
            && $coach !== null
            && $attendanceList->group()
            ->whereHas('coaches', function ($query) use ($coach) {
                $query->whereKey($coach->id);
            })
            ->exists();
    }

    /**
     * Only administrators can create attendance lists.
     */
    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Only administrators can update attendance lists.
     */
    public function update(User $user, AttendanceList $attendanceList): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Only administrators can delete attendance lists.
     */
    public function delete(User $user, AttendanceList $attendanceList): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Only administrators can restore attendance lists.
     */
    public function restore(User $user, AttendanceList $attendanceList): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Only administrators can permanently delete attendance lists.
     */
    public function forceDelete(User $user, AttendanceList $attendanceList): bool
    {
        return $user->isAdministrator();
    }
}

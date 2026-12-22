<?php

namespace App\Policies;

use App\Models\AttendanceList;
use App\Models\AttendanceStudent;
use App\Models\User;

class AttendanceStudentPolicy
{
    /**
     * Determine whether the user can view attendance records.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator()
            || ($user->isCoach() && $user->coach()->exists());
    }

    /**
     * Determine whether the user can view an attendance record.
     */
    public function view(
        User $user,
        AttendanceStudent $attendanceStudent
    ): bool {
        if ($user->isAdministrator()) {
            return true;
        }

        $coach = $user->coach;

        if (!$user->isCoach() || !$coach) {
            return false;
        }

        return $attendanceStudent->attendanceList()
            ->whereHas('group.coaches', function ($query) use ($coach) {
                $query->whereKey($coach->id);
            })
            ->exists();
    }

    /**
     * Determine whether the user can create attendance records.
     */
    public function create(User $user): bool
    {
        return $user->isAdministrator()
            || ($user->isCoach() && $user->coach()->exists());
    }

    /**
     * Determine whether the user can record attendance
     * for a particular attendance list.
     */
    public function createForList(
        User $user,
        AttendanceList $attendanceList
    ): bool {
        if ($user->isAdministrator()) {
            return true;
        }

        $coach = $user->coach;

        if (!$user->isCoach() || !$coach) {
            return false;
        }

        return $attendanceList->group()
            ->whereHas('coaches', function ($query) use ($coach) {
                $query->whereKey($coach->id);
            })
            ->exists();
    }


    /**
     * Determine whether the user can update an attendance record.
     *
     * Coaches can only update records they originally recorded
     * for groups assigned to them.
     */
    public function update(User $user, AttendanceStudent $attendanceStudent): bool
    {
        if ($user->isAdministrator()) {
            return true;
        }

        $coach = $user->coach;

        if (!$user->isCoach() || !$coach) {
            return false;
        }

        return (int) $attendanceStudent->recorded_by === (int) $user->id
            && $attendanceStudent->attendanceList()
            ->whereHas('group.coaches', function ($query) use ($coach) {
                $query->whereKey($coach->id);
            })
            ->exists();
    }


    /**
     * Only administrators can delete attendance records.
     */
    public function delete(
        User $user,
        AttendanceStudent $attendanceStudent
    ): bool {
        return $user->isAdministrator();
    }
}

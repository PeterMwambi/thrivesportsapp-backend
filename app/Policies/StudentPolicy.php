<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    /**
     * Determine whether the user can view any students.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdministrator()
            || ($user->isCoach() && $user->coach()->exists());
    }

    /**
     * Determine whether the user can view a student.
     */
    public function view(User $user, Student $student): bool
    {
        if ($user->isAdministrator()) {
            return true;
        }

        $coach = $user->coach;

        return $user->isCoach()
            && $coach !== null
            && $student->group()
            ->whereHas('coaches', function ($query) use ($coach) {
                $query->whereKey($coach->id);
            })
            ->exists();
    }

    /**
     * Determine whether the user can create students.
     */
    public function create(User $user): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Determine whether the user can update a student.
     */
    public function update(User $user, Student $student): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Determine whether the user can delete a student.
     */
    public function delete(User $user, Student $student): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Determine whether the user can restore a student.
     */
    public function restore(User $user, Student $student): bool
    {
        return $user->isAdministrator();
    }

    /**
     * Determine whether the user can permanently delete a student.
     */
    public function forceDelete(User $user, Student $student): bool
    {
        return $user->isAdministrator();
    }
}

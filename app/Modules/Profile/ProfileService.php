<?php

namespace App\Modules\Profile;

use App\Models\User;
use App\Modules\Authorization\ChangePasswordDTO;
use Illuminate\Support\Facades\DB;

class ProfileService
{
    /**
     * Update the authenticated user's personal information.
     */
    /**
     * Update the authenticated user's personal information.
     */
    public function updateProfile(
        User $user,
        ProfileDTO $dto
    ): User {
        return DB::transaction(function () use ($user, $dto) {
            $userAttributes = [];

            if (in_array('name', $dto->providedFields, true)) {
                $userAttributes['name'] = $dto->name;
            }

            if (in_array('email', $dto->providedFields, true)) {
                $userAttributes['email'] = $dto->email;
            }

            $user->fill($userAttributes)->save();

            if ($user->isCoach() && $user->coach) {
                $coachAttributes = [];

                if (in_array('firstname', $dto->providedFields, true)) {
                    $coachAttributes['firstname'] = $dto->firstname;
                }

                if (in_array('lastname', $dto->providedFields, true)) {
                    $coachAttributes['lastname'] = $dto->lastname;
                }

                if (in_array('phone_number', $dto->providedFields, true)) {
                    $coachAttributes['phone_number'] = $dto->phoneNumber;
                }

                if (in_array('gender', $dto->providedFields, true)) {
                    $coachAttributes['gender'] = $dto->gender;
                }

                $user->coach->fill($coachAttributes)->save();
            }

            return $user->load('coach');
        });
    }

    /**
     * Change the authenticated user's password.
     */
    public function changePassword(
        User $user,
        ChangePasswordDTO $dto
    ): User {
        $user->forceFill([
            'password' => $dto->newPassword,
            'must_change_password' => false,
        ])->save();

        return $user->load('coach');
    }
}

<?php

namespace App\Modules\Profile;

use App\Enums\ImagePreset;
use App\Models\User;
use App\Modules\Authorization\ChangePasswordDTO;
use App\Support\ImageStorage;
use Illuminate\Support\Facades\DB;
use Throwable;

class ProfileService
{
    private const IMAGE_DIRECTORY = 'users/profile-images';

    /**
     * Update the authenticated user's personal information.
     */
    public function updateProfile(
        User $user,
        ProfileDTO $dto
    ): User {
        $oldImagePath = $user->image_url;
        $newImagePath = null;

        try {
            return DB::transaction(function () use (
                $user,
                $dto,
                $oldImagePath,
                &$newImagePath
            ) {
                $userAttributes = [];

                if (in_array('name', $dto->providedFields, true)) {
                    $userAttributes['name'] = $dto->name;
                }

                if (in_array('email', $dto->providedFields, true)) {
                    $userAttributes['email'] = $dto->email;
                }

                if ($dto->removeImage) {
                    $userAttributes['image_url'] = null;
                } elseif ($dto->image) {
                    $newImagePath = ImageStorage::store(
                        image: $dto->image,
                        directory: self::IMAGE_DIRECTORY,
                        name: $user->name,
                        preset: ImagePreset::PROFILE,
                    );

                    $userAttributes['image_url'] = $newImagePath;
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

                if (
                    $oldImagePath &&
                    ($dto->removeImage || $newImagePath)
                ) {
                    DB::afterCommit(
                        fn() => ImageStorage::delete($oldImagePath)
                    );
                }

                return $user->load('coach');
            });
        } catch (Throwable $exception) {
            if ($newImagePath) {
                ImageStorage::delete($newImagePath);
            }

            throw $exception;
        }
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

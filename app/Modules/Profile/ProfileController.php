<?php

namespace App\Modules\Profile;

use App\Http\Controllers\Controller;
use App\Modules\Authorization\ChangePasswordDTO;
use App\Modules\Authorization\ChangePasswordRequest;

class ProfileController extends Controller
{
    public function __construct(
        private readonly ProfileService $profileService
    ) {}

    /**
     * Update the authenticated user's personal information.
     */
    public function update(ProfileRequest $request): ProfileResource
    {
        $dto = ProfileDTO::fromArray($request->validated());

        $user = $this->profileService->updateProfile(
            $request->user(),
            $dto
        );

        return ProfileResource::make($user);
    }

    /**
     * Change the authenticated user's password.
     */
    public function changePassword(
        ChangePasswordRequest $request
    ): ProfileResource {
        $dto = ChangePasswordDTO::fromArray($request->validated());

        $user = $this->profileService->changePassword(
            $request->user(),
            $dto
        );

        return ProfileResource::make($user);
    }
}

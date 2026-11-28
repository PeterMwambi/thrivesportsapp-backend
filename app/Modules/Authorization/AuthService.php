<?php

namespace App\Modules\Authorization;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Authenticate an administrator or coach.
     */
    public function login(LoginDTO $dto, Request $request): User
    {
        $user = User::with('coach')
            ->where('email', $dto->email)
            ->first();

        // Only administrator and coach accounts are allowed.
        if (
            !$user ||
            !in_array($user->role, [
                User::ROLE_ADMINISTRATOR,
                User::ROLE_COACH,
            ], true)
        ) {
            throw new AuthenticationException(
                'The provided credentials are incorrect.'
            );
        }

        // Every coach account must have an associated coach profile.
        if ($user->isCoach() && !$user->coach) {
            throw new AuthenticationException(
                'The provided credentials are incorrect.'
            );
        }

        // Authenticate using Laravel's session guard.
        if (!Auth::guard('web')->attempt(
            [
                'email' => $dto->email,
                'password' => $dto->password,
            ],
            $dto->remember
        )) {
            throw new AuthenticationException(
                'The provided credentials are incorrect.'
            );
        }

        // Regenerate the session ID to prevent session fixation.
        $request->session()->regenerate();

        $user = Auth::guard('web')->user();

        if (!$user instanceof User) {
            throw new AuthenticationException(
                'The provided credentials are incorrect.'
            );
        }

        return $user->load('coach');
    }

    /**
     * Log out the authenticated user.
     */
    public function logout(Request $request): void
    {
        Auth::guard('web')->logout();

        // Invalidate the current session.
        $request->session()->invalidate();

        // Generate a new CSRF token.
        $request->session()->regenerateToken();
    }

    /**
     * Retrieve the authenticated user.
     */
    public function user(Request $request): User
    {
        $user = $request->user();

        if (!$user) {
            throw new AuthenticationException(
                'Unauthenticated.'
            );
        }

        return $user->loadMissing('coach');
    }

    /**
     * Change the authenticated user's password.
     */
    public function changePassword(
        ChangePasswordDTO $dto,
        Request $request
    ): User {
        $user = $request->user();

        if (!$user) {
            throw new AuthenticationException(
                'Unauthenticated.'
            );
        }

        // Verify the current password again at service level.
        if (!Hash::check($dto->currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [
                    'The current password is incorrect.',
                ],
            ]);
        }

        // The User model's hashed cast will hash this password.
        $user->password = $dto->newPassword;

        // Complete the password-change requirement.
        $user->must_change_password = false;

        $user->save();

        // Regenerate the session after the credential change.
        $request->session()->regenerate();

        return $user->load('coach');
    }

    /**
     * Send a password-reset link to an administrator or coach.
     */
    public function forgotPassword(ForgotPasswordDTO $dto): void
    {
        $userExists = User::query()
            ->where('email', $dto->email)
            ->whereIn('role', [
                User::ROLE_ADMINISTRATOR,
                User::ROLE_COACH,
            ])
            ->exists();

        // Do not reveal whether an account exists.
        if (!$userExists) {
            return;
        }

        Password::sendResetLink([
            'email' => $dto->email,
        ]);
    }

    /**
     * Reset an administrator's or coach's password.
     */
    public function resetPassword(ResetPasswordDTO $dto): void
    {
        $userExists = User::query()
            ->where('email', $dto->email)
            ->whereIn('role', [
                User::ROLE_ADMINISTRATOR,
                User::ROLE_COACH,
            ])
            ->exists();

        if (!$userExists) {
            throw ValidationException::withMessages([
                'email' => [
                    'This password reset link is invalid or has expired.',
                ],
            ]);
        }

        $status = Password::reset(
            [
                'email' => $dto->email,
                'token' => $dto->token,
                'password' => $dto->newPassword,
                'password_confirmation' => $dto->newPassword,
            ],
            function (User $user, string $password): void {
                // The User model's hashed cast handles password hashing.
                $user->password = $password;

                // Rotate the remember token.
                $user->setRememberToken(Str::random(60));

                // A successful reset satisfies any forced password change.
                $user->must_change_password = false;

                $user->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [
                    'This password reset link is invalid or has expired.',
                ],
            ]);
        }
    }
}

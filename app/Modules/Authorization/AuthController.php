<?php

namespace App\Modules\Authorization;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuthService $authService
    ) {}

    /**
     * Authenticate a user.
     */
    public function login(LoginRequest $request): AuthResource
    {
        $dto = LoginDTO::fromArray($request->validated());

        $user = $this->authService->login($dto, $request);

        return AuthResource::make($user);
    }

    /**
     * Log out the authenticated user.
     */
    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request);

        return response()->json([
            'message' => 'You have been logged out successfully.',
        ]);
    }

    /**
     * Return the authenticated user.
     */
    public function user(Request $request): AuthResource
    {
        $user = $this->authService->user($request);

        return AuthResource::make($user);
    }

    /**
     * Change the authenticated user's password.
     */
    public function changePassword(
        ChangePasswordRequest $request
    ): AuthResource {
        $dto = ChangePasswordDTO::fromArray($request->validated());

        $user = $this->authService->changePassword($dto, $request);

        return AuthResource::make($user);
    }

    /**
     * Send a password reset link.
     */
    public function forgotPassword(
        ForgotPasswordRequest $request
    ): JsonResponse {
        $dto = ForgotPasswordDTO::fromArray($request->validated());

        $this->authService->forgotPassword($dto);

        return response()->json([
            'message' => 'If an eligible account exists, a password reset link has been sent.',
        ]);
    }

    /**
     * Reset a user's password.
     */
    public function resetPassword(
        ResetPasswordRequest $request
    ): JsonResponse {
        $dto = ResetPasswordDTO::fromArray($request->validated());

        $this->authService->resetPassword($dto);

        return response()->json([
            'message' => 'Your password has been reset successfully.',
        ]);
    }
}

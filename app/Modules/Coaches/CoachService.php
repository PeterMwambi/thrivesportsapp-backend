<?php

namespace App\Modules\Coaches;

use App\Models\Coach;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class CoachService
{
    /**
     * Create a coach account and profile.
     */
    public static function create(CoachDTO $dto): Coach
    {
        $coach = DB::transaction(function () use ($dto) {
            $user = User::create([
                ...$dto->toUserTable(),
                'password' => Hash::make(Str::random(64)),
            ]);

            return Coach::create(
                $dto->toCoachTable($user->id)
            );
        });

        $coach->load('user:id,name,email');
        $coach->loadCount('groups');

        try {
            $status = Password::sendResetLink([
                'email' => $coach->user->email,
            ]);

            if ($status !== Password::RESET_LINK_SENT) {
                throw new RuntimeException(
                    __($status)
                );
            }
        } catch (Throwable $exception) {
            Log::error('Failed to send coach password setup email.', [
                'coach_id' => $coach->id,
                'user_id' => $coach->user_id,
                'exception' => $exception->getMessage(),
            ]);

            throw new RuntimeException(
                'The coach was created, but the password setup email could not be sent. Please retry email delivery.',
                previous: $exception
            );
        }

        return $coach;
    }

    /**
     * Update a coach and their associated user account.
     */
    public static function update(Coach $coach, CoachDTO $dto): Coach
    {
        return DB::transaction(function () use ($coach, $dto) {
            $coach->user->update([
                'name' => trim("{$dto->firstname} {$dto->lastname}"),
                'email' => $dto->email,
            ]);

            $coach->update(
                $dto->toCoachTable($coach->user_id)
            );

            return $coach->fresh()
                ->load('user:id,name,email')
                ->loadCount('groups');
        });
    }
    /**
     * Delete a coach and their associated user account.
     */
    public static function delete(Coach $coach): array
    {
        return DB::transaction(function () use ($coach) {
            if ($coach->sessionPlans()->exists()) {
                return [
                    'success' => false,
                    'message' => 'This coach cannot be permanently deleted because they have existing session plans. Please delete or reassign the session plans first.',
                ];
            }

            $user = $coach->user;

            $coach->delete();

            $user?->delete();

            return [
                'success' => true,
                'message' => 'Coach deleted successfully.',
            ];
        });
    }
}

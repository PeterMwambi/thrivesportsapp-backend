<?php

namespace Database\Seeders;

use App\Models\Coach;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InitialAdministratorSeeder extends Seeder
{
    /**
     * Seed the initial administrator and coach account.
     */
    public function run(): void
    {
        $passwordHash = env('INITIAL_ADMIN_PASSWORD_HASH');

        if (empty($passwordHash)) {
            throw new RuntimeException(
                'INITIAL_ADMIN_PASSWORD_HASH must be configured in the .env file.'
            );
        }

        // Ensure that the supplied value is already a valid password hash.
        $passwordInfo = password_get_info($passwordHash);

        if (empty($passwordInfo['algo'])) {
            throw new RuntimeException(
                'INITIAL_ADMIN_PASSWORD_HASH must contain a valid password hash.'
            );
        }

        DB::transaction(function () use ($passwordHash) {
            $user = User::firstOrCreate(
                [
                    'email' => 'admin@thrivesportske.com',
                ],
                [
                    'name' => 'Adie Robert',
                    'password' => $passwordHash,
                    'role' => User::ROLE_ADMINISTRATOR,
                    'email_verified_at' => now(),
                    'must_change_password' => false,
                ]
            );

            Coach::firstOrCreate(
                [
                    'user_id' => $user->id,
                ],
                [
                    'firstname' => 'Adie',
                    'lastname' => 'Robert',
                    'phone_number' => null,
                    'gender' => null,
                ]
            );
        });
    }
}

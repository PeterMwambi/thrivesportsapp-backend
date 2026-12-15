<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Gate;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Login Rate Limiter
        |--------------------------------------------------------------------------
        */

        RateLimiter::for('login', function (Request $request) {
            $email = Str::lower($request->input('email', ''));

            return Limit::perMinute(5)->by(
                $email . '|' . $request->ip()
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Forgot Password Rate Limiter
        |--------------------------------------------------------------------------
        */

        RateLimiter::for('forgot-password', function (Request $request) {
            $email = Str::lower($request->input('email', ''));

            return Limit::perMinute(3)->by(
                $email . '|' . $request->ip()
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Reset Password Rate Limiter
        |--------------------------------------------------------------------------
        */

        RateLimiter::for('reset-password', function (Request $request) {
            $email = Str::lower($request->input('email', ''));

            return Limit::perMinute(5)->by(
                $email . '|' . $request->ip()
            );
        });

        /*
        |--------------------------------------------------------------------------
        | Password Reset URL
        |--------------------------------------------------------------------------
        |
        | Redirect password reset notifications to the Next.js frontend.
        | This applies to both coach account activation and forgotten passwords.
        |
        */

        ResetPassword::createUrlUsing(
            function (User $user, string $token): string {
                return rtrim(config('frontend.url'), '/')
                    . '/reset-password?'
                    . http_build_query([
                        'token' => $token,
                        'email' => $user->email,
                    ]);
            }
        );



        /*
|--------------------------------------------------------------------------
| Authorization Gates
|--------------------------------------------------------------------------
|
| Define custom authorization gates for specific actions.
|
*/

        Gate::define(
            'viewAdministratorDashboard',
            [\App\Policies\DashboardPolicy::class, 'viewAdministratorDashboard']
        );

        Gate::define(
            'viewCoachDashboard',
            [\App\Policies\DashboardPolicy::class, 'viewCoachDashboard']
        );
    }
}

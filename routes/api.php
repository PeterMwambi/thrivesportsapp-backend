
<?php

use App\Modules\Authorization\AuthController;
use Illuminate\Support\Facades\Route;
use App\Modules\Schools\SchoolController;
use App\Modules\Coaches\CoachController;
/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Public Authentication Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/user', [AuthController::class, 'user']);
        Route::post('/change-password', [AuthController::class, 'changePassword']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);
    });
    /*
    |--------------------------------------------------------------------------
    | Protected Application Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware([
        'auth:sanctum',
        'password.changed',
        'role:administrator,coach',
    ])->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Read-Only Access For Coaches
        |--------------------------------------------------------------------------
        |
        | Administrators have full access.
        | Coaches can only perform GET, HEAD and OPTIONS requests.
        |
        */

        Route::middleware('read.only')->group(function () {
            /*
            |--------------------------------------------------------------------------
            | Schools Routes
            |--------------------------------------------------------------------------
            |
            | Administrators:
            | - View schools.
            | - Create schools.
            | - Update schools.
            | - Delete schools.
            |
            | Coaches:
            | - View schools only.
            |
            */
            Route::apiResource('/schools', SchoolController::class)
                ->parameters(['schools' => 'school'])
                ->except(['create', 'edit']);


            /*
            |--------------------------------------------------------------------------
            | Coaches Routes
            |--------------------------------------------------------------------------
            |
            | Administrators:
            | - View coaches.
            | - Create coach accounts.
            | - Update coaches.
            | - Delete coaches.
            |
            | Coaches:
            | - View coaches only.
            |
            */

            Route::apiResource('/coaches', CoachController::class)
                ->parameters(['coaches' => 'coach'])
                ->except(['create', 'edit']);
        });

        /*
        |--------------------------------------------------------------------------
        | Session Plans Routes
        |--------------------------------------------------------------------------
        |
        | Administrators and coaches can write.
        | Coach ownership and group assignment are enforced by policies.
        |
        */

        // Session Plans routes

        /*
        |--------------------------------------------------------------------------
        | Attendance Routes
        |--------------------------------------------------------------------------
        |
        | Attendance Lists:
        | - Administrators manage attendance lists.
        | - Coaches view lists for their assigned groups.
        |
        | Attendance Records:
        | - Administrators and assigned coaches can record attendance.
        | - Coaches can update only records they originally recorded.
        |
        */

        // Attendance routes
    });
});

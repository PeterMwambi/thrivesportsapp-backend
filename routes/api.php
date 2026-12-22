
<?php

use App\Modules\AttendanceLists\AttendanceListController;
use App\Modules\AttendanceStudents\AttendanceStudentController;
use App\Modules\Authorization\AuthController;
use App\Modules\Coaches\CoachController;
use App\Modules\Dashboard\DashboardController;
use App\Modules\Groups\GroupController;
use App\Modules\Profile\ProfileController;
use App\Modules\RecycleBin\RecycleBinController;
use App\Modules\Schools\SchoolController;
use App\Modules\SessionPlans\SessionPlanController;
use App\Modules\Students\StudentController;
use App\Modules\Terms\TermController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // Authentication
    Route::prefix('auth')->group(function () {

        // Public authentication routes.
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('/reset-password', [AuthController::class, 'resetPassword']);

        // Authenticated routes.
        Route::middleware('auth:sanctum')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/user', [AuthController::class, 'user']);
            Route::post('/change-password', [AuthController::class, 'changePassword']);
        });
    });

    // Protected application routes
    Route::middleware([
        'auth:sanctum',
        'password.changed',
        'role:administrator,coach',
    ])->group(function () {

        // Read-only access for coaches
        Route::middleware('read.only')->group(function () {

            // Schools
            Route::get('/schools/options', [SchoolController::class, 'options']);
            Route::apiResource('/schools', SchoolController::class)
                ->parameters(['schools' => 'school'])
                ->except(['create', 'edit']);

            // Coaches
            Route::get('/coaches/options', [CoachController::class, 'options']);
            Route::apiResource('/coaches', CoachController::class)
                ->parameters(['coaches' => 'coach'])
                ->except(['create', 'edit']);

            // Groups
            Route::get('/groups/options', [GroupController::class, 'options']);
            Route::apiResource('/groups', GroupController::class)
                ->parameters(['groups' => 'group'])
                ->except(['create', 'edit']);

            // Students
            Route::get('/students/options', [StudentController::class, 'options']);
            Route::apiResource('/students', StudentController::class)
                ->parameters(['students' => 'student'])
                ->except(['create', 'edit']);

            // Terms
            Route::apiResource('/terms', TermController::class)
                ->parameters(['terms' => 'id'])
                ->except(['create', 'edit']);

            // Attendance lists
            Route::apiResource('/attendance-lists', AttendanceListController::class)
                ->parameters(['attendance-lists' => 'id'])
                ->except(['create', 'edit']);
            // Administrator dashboard
            Route::get('/dashboard', [DashboardController::class, 'index']);
            Route::get('/dashboard/coach', [DashboardController::class, 'coach']);
        });

        // Recycle Bin (Administrator only)
        Route::middleware('role:administrator')
            ->prefix('recycle-bin')
            ->controller(RecycleBinController::class)
            ->group(function () {
                Route::get('/', 'index');
                Route::post('/{type}/{id}/restore', 'restore');
                Route::delete('/{type}/{id}', 'destroy');
                Route::delete('/', 'empty');
            });

        // Profile
        Route::prefix('profile')->controller(ProfileController::class)->group(function () {
            Route::put('/', 'update');
            Route::put('/password', 'changePassword');
        });

        // Session plans
        Route::get('/session-plans/options', [SessionPlanController::class, 'options']);
        Route::get(
            '/session-plans/{id}/export',
            [SessionPlanController::class, 'export']
        );
        Route::apiResource('/session-plans', SessionPlanController::class)
            ->parameters(['session-plans' => 'id'])
            ->except(['create', 'edit']);

        // Attendance students
        Route::get('/attendance-students/{id}/export', [
            AttendanceStudentController::class,
            'export',
        ]);
        Route::apiResource('/attendance-students', AttendanceStudentController::class)
            ->parameters(['attendance-students' => 'id'])
            ->except(['create', 'edit']);
    });
});

<?php

namespace App\Modules\Dashboard;

use Illuminate\Support\Facades\Gate;

class DashboardController
{
    /**
     * Display administrator dashboard data.
     */
    public function index()
    {
        Gate::authorize('viewAdministratorDashboard');

        $dashboard = app(DashboardService::class)->dashboard();

        return new DashboardResource($dashboard);
    }

    /**
     * Display coach dashboard data.
     */
    public function coach()
    {
        Gate::authorize('viewCoachDashboard');

        $coach = request()->user()->coach;

        abort_unless($coach, 403, 'Coach profile not found.');

        $dashboard = app(DashboardService::class)->coachDashboard($coach);

        return new CoachDashboardResource($dashboard);
    }
}

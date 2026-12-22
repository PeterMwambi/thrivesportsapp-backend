<?php

namespace App\Modules\SessionPlans;

use App\Models\SessionPlan;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class SessionPlanService
{
    private function relations(): array
    {
        return ['coach', 'group.school'];
    }

    public function create(SessionPlanDTO $dto): SessionPlan
    {
        return DB::transaction(function () use ($dto) {
            $sessionPlan = SessionPlan::create(
                $dto->toSessionPlanTable()
            );

            return $sessionPlan->load($this->relations());
        });
    }

    public function update(
        SessionPlan $sessionPlan,
        SessionPlanDTO $dto
    ): SessionPlan {
        return DB::transaction(function () use ($sessionPlan, $dto) {
            $sessionPlan->update(
                $dto->toSessionPlanTable()
            );

            return $sessionPlan->load($this->relations());
        });
    }

    public function delete(SessionPlan $sessionPlan): bool
    {
        return DB::transaction(function () use ($sessionPlan) {
            return (bool) $sessionPlan->delete();
        });
    }

    public function load(SessionPlan $sessionPlan): SessionPlan
    {
        return $sessionPlan->load($this->relations());
    }

    /**
     * Generate a downloadable PDF for a session plan.
     */
    public function export(SessionPlan $sessionPlan): Response
    {
        $sessionPlan->loadMissing($this->relations());

        $filename = 'session-plan-' . str($sessionPlan->topic)->slug()
            . '-' . $sessionPlan->session_date->format('Y-m-d')
            . '.pdf';

        return Pdf::loadView('session-plans.pdf', [
            'sessionPlan' => $sessionPlan,
        ])
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }
}

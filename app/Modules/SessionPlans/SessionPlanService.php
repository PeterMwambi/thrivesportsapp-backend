<?php

namespace App\Modules\SessionPlans;

use App\Models\SessionPlan;
use Illuminate\Support\Facades\DB;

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
}

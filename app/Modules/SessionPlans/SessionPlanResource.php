<?php

namespace App\Modules\SessionPlans;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SessionPlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'coach_id' => $this->coach_id,
            'group_id' => $this->group_id,

            'topic' => $this->topic,
            'objective' => $this->objective,
            'category' => $this->category,

            'session_date' => $this->session_date?->format('Y-m-d'),
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'duration_minutes' => $this->duration_minutes,
            'location' => $this->location,

            'equipment' => $this->equipment ?? [],
            'activities' => $this->activities ?? [],

            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),

            'coach' => $this->whenLoaded('coach', fn() => [
                'id' => $this->coach->id,
                'fullname' => trim(
                    $this->coach->firstname . ' ' . $this->coach->lastname
                ),
            ]),

            'group' => $this->whenLoaded('group', fn() => [
                'id' => $this->group->id,
                'name' => $this->group->name,
                'school_id' => $this->group->school_id,

                'school' => $this->group->relationLoaded('school')
                    ? [
                        'id' => $this->group->school?->id,
                        'name' => $this->group->school?->name,
                    ]
                    : null,
            ]),
        ];
    }
}

<?php

namespace App\Modules\Dashboard;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CoachDashboardResource extends JsonResource
{
    /**
     * Transform the coach dashboard data.
     */
    public function toArray(Request $request): array
    {
        return [
            'statistics' => $this['statistics'],

            'recent_attendance' => $this['recent_attendance']
                ->map(fn($record) => [
                    'id' => $record->id,
                    'date' => $record->date?->toDateString(),

                    'present_count' => count(
                        $record->students['present'] ?? []
                    ),

                    'absent_count' => count(
                        $record->students['absent'] ?? []
                    ),

                    'group' => [
                        'id' => $record->attendanceList?->group?->id,
                        'name' => $record->attendanceList?->group?->name,
                    ],

                    'school' => [
                        'id' => $record->attendanceList?->group?->school?->id,
                        'name' => $record->attendanceList?->group?->school?->name,
                    ],

                    'recorded_by' => $record->recordedBy?->name,
                ]),

            'recent_session_plans' => $this['recent_session_plans']
                ->map(fn($plan) => [
                    'id' => $plan->id,
                    'topic' => $plan->topic,
                    'category' => $plan->category,

                    'coach' => [
                        'id' => $plan->coach?->id,
                        'name' => $plan->coach?->firstname . ' ' . $plan->coach?->lastname,
                    ],

                    'session_date' => $plan->session_date?->toDateString(),
                    'start_time' => $plan->start_time,
                    'end_time' => $plan->end_time,

                    'group' => [
                        'id' => $plan->group?->id,
                        'name' => $plan->group?->name,
                    ],

                    'school' => [
                        'id' => $plan->group?->school?->id,
                        'name' => $plan->group?->school?->name,
                    ],
                ]),
        ];
    }
}

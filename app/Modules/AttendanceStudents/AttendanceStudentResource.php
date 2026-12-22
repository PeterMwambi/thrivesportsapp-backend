<?php

namespace App\Modules\AttendanceStudents;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceStudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,

            'attendance_list_id' => $this->attendance_list_id,
            'recorded_by' => $this->recorded_by,

            'date' => $this->date?->format('Y-m-d'),

            // Historical snapshot of student names at the time attendance was recorded.
            'students' => [
                'present' => $this->students['present'] ?? [],
                'absent' => $this->students['absent'] ?? [],
            ],

            'attendance_list' => $this->whenLoaded(
                'attendanceList',
                fn() => [
                    'id' => $this->attendanceList->id,
                    'name' => $this->attendanceList->name,

                    'term' => $this->when(
                        $this->attendanceList->relationLoaded('term'),
                        fn() => [
                            'id' => $this->attendanceList->term->id,
                            'name' => $this->attendanceList->term->name,
                            'year' => $this->attendanceList->term->year,
                        ]
                    ),

                    'group' => $this->when(
                        $this->attendanceList->relationLoaded('group'),
                        fn() => [
                            'id' => $this->attendanceList->group->id,
                            'name' => $this->attendanceList->group->name,

                            'school' => $this->when(
                                $this->attendanceList->group->relationLoaded('school'),
                                fn() => [
                                    'id' => $this->attendanceList->group->school->id,
                                    'name' => $this->attendanceList->group->school->name,
                                ]
                            ),
                        ]
                    ),
                ]
            ),

            'recorder' => $this->whenLoaded(
                'recordedBy',
                fn() => $this->recordedBy ? [
                    'id' => $this->recordedBy->id,
                    'name' => $this->recordedBy->name,
                ] : null
            ),

            'session_plan' => $this->whenLoaded(
                'sessionPlan',
                fn() => $this->sessionPlan ? [
                    'id' => $this->sessionPlan->id,
                    'topic' => $this->sessionPlan->topic,
                    'objective' => $this->sessionPlan->objective,
                    'category' => $this->sessionPlan->category,
                    'session_date' => $this->sessionPlan->session_date?->format('Y-m-d'),
                    'start_time' => $this->sessionPlan->start_time,
                    'end_time' => $this->sessionPlan->end_time,
                    'duration_minutes' => $this->sessionPlan->duration_minutes,
                    'location' => $this->sessionPlan->location,
                ] : null
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

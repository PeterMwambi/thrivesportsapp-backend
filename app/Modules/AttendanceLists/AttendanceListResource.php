<?php

namespace App\Modules\AttendanceLists;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceListResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'term_id' => $this->term_id,
            'group_id' => $this->group_id,
            'created_by' => $this->created_by,

            'name' => $this->name,
            'description' => $this->description,

            'term' => $this->whenLoaded('term', fn() => [
                'id' => $this->term->id,
                'name' => $this->term->name,
                'year' => $this->term->year,
                'start_date' => $this->term->start_date?->format('Y-m-d'),
                'end_date' => $this->term->end_date?->format('Y-m-d'),
                'status' => $this->term->status,
            ]),

            'group' => $this->whenLoaded('group', fn() => [
                'id' => $this->group->id,
                'name' => $this->group->name,
                'school' => $this->group->relationLoaded('school')
                    ? [
                        'id' => $this->group->school->id,
                        'name' => $this->group->school->name,
                    ]
                    : null,
            ]),

            'creator' => $this->whenLoaded('createdBy', fn() => [
                'id' => $this->createdBy->id,
                'name' => $this->createdBy->name,
            ]),

            'attendance_students_count' => $this->whenCounted(
                'attendanceStudents'
            ),

            'attendance_students' => $this->whenLoaded(
                'attendanceStudents',
                fn() => $this->attendanceStudents->map(fn($attendanceStudent) => [
                    'id' => $attendanceStudent->id,
                    'date' => $attendanceStudent->date?->format('Y-m-d'),
                    'students' => $attendanceStudent->students,
                    'created_at' => $attendanceStudent->created_at,
                ])
            ),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

<?php

namespace App\Modules\AttendanceStudents;

class AttendanceStudentDTO
{
    public function __construct(
        public readonly int $attendance_list_id,
        public readonly string $date,
        public readonly array $present_student_ids,
    ) {}

    /**
     * Create DTO from request array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            attendance_list_id: (int) $data['attendance_list_id'],
            date: $data['date'],
            present_student_ids: array_map(
                'intval',
                $data['present_student_ids'] ?? []
            ),
        );
    }

    /**
     * Data for attendance_students table.
     *
     * Present and absent student names are generated
     * by the service using the group's current roster.
     */
    public function toAttendanceStudentTable(
        int $recordedBy,
        array $presentStudents,
        array $absentStudents
    ): array {
        return [
            'attendance_list_id' => $this->attendance_list_id,
            'recorded_by' => $recordedBy,
            'date' => $this->date,
            'students' => [
                'present' => $presentStudents,
                'absent' => $absentStudents,
            ],
        ];
    }
}

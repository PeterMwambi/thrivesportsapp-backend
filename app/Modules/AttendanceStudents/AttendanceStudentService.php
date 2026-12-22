<?php

namespace App\Modules\AttendanceStudents;

use App\Models\AttendanceList;
use App\Models\AttendanceStudent;
use App\Models\SessionPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class AttendanceStudentService
{
    /**
     * Relationships loaded for attendance records.
     */
    private function relations(): array
    {
        return [
            'attendanceList.term',
            'attendanceList.group.school',
            'recordedBy',
        ];
    }

    /**
     * Generate unique Present and Absent student snapshots.
     */
    private function studentSnapshot(AttendanceStudentDTO $dto): array
    {
        $attendanceList = AttendanceList::with('group.students')
            ->findOrFail($dto->attendance_list_id);

        // Ensure each student appears only once in the roster.
        $students = $attendanceList->group->students
            ->unique('id')
            ->values();

        $presentIds = collect($dto->present_student_ids)
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();

        // Ensure every submitted Present student belongs to this group.
        $validPresentIds = $students
            ->whereIn('id', $presentIds)
            ->pluck('id');

        if ($validPresentIds->count() !== $presentIds->count()) {
            throw ValidationException::withMessages([
                'present_student_ids' => [
                    'One or more selected students do not belong to this group.',
                ],
            ]);
        }

        $presentIdLookup = $presentIds->flip();

        $presentStudents = [];
        $absentStudents = [];

        foreach ($students as $student) {
            $studentData = [
                'id' => $student->id,
                'name' => trim(
                    $student->first_name . ' ' . $student->last_name
                ),
            ];

            if ($presentIdLookup->has($student->id)) {
                $presentStudents[] = $studentData;
            } else {
                $absentStudents[] = $studentData;
            }
        }

        return [
            'present' => $presentStudents,
            'absent' => $absentStudents,
        ];
    }

    /**
     * Create an attendance record.
     */
    public function create(
        AttendanceStudentDTO $dto,
        int $recordedBy
    ): AttendanceStudent {
        return DB::transaction(function () use ($dto, $recordedBy) {
            $snapshot = $this->studentSnapshot($dto);

            $attendanceStudent = AttendanceStudent::create(
                $dto->toAttendanceStudentTable(
                    $recordedBy,
                    $snapshot['present'],
                    $snapshot['absent']
                )
            );

            $attendanceStudent->load($this->relations());

            return $this->loadSessionPlan($attendanceStudent);
        });
    }

    /**
     * Update an attendance record.
     *
     * Administrators can update any record.
     * Coaches can update records belonging to groups assigned to them.
     */
    public function update(
        AttendanceStudentDTO $dto,
        AttendanceStudent $attendanceStudent
    ): AttendanceStudent {
        return DB::transaction(function () use ($dto, $attendanceStudent) {
            $snapshot = $this->studentSnapshot($dto);

            $attendanceStudent->update(
                $dto->toAttendanceStudentTable(
                    recordedBy: $attendanceStudent->recorded_by,
                    presentStudents: $snapshot['present'],
                    absentStudents: $snapshot['absent']
                )
            );

            $attendanceStudent->load($this->relations());

            return $this->loadSessionPlan($attendanceStudent);
        });
    }

    /**
     * Load an attendance record with its relationships.
     */
    public function load(
        AttendanceStudent $attendanceStudent
    ): AttendanceStudent {
        $attendanceStudent->load($this->relations());

        return $this->loadSessionPlan($attendanceStudent);
    }

    /**
     * Delete an attendance record.
     */
    public function delete(AttendanceStudent $attendanceStudent): bool
    {
        return DB::transaction(
            fn() => (bool) $attendanceStudent->delete()
        );
    }

    /**
     * Load the session plan matching the attendance group's date.
     */
    private function loadSessionPlan(
        AttendanceStudent $attendanceStudent
    ): AttendanceStudent {
        $sessionPlan = SessionPlan::query()
            ->where(
                'group_id',
                $attendanceStudent->attendanceList->group_id
            )
            ->whereDate('session_date', $attendanceStudent->date)
            ->first();

        $attendanceStudent->setRelation('sessionPlan', $sessionPlan);

        return $attendanceStudent;
    }

    /**
     * Generate a downloadable PDF for an attendance session.
     */
    public function export(AttendanceStudent $attendanceStudent): Response
    {
        $attendanceStudent = $this->load($attendanceStudent);

        $filename = 'attendance-session-'
            . $attendanceStudent->date->format('Y-m-d')
            . '-'
            . $attendanceStudent->id
            . '.pdf';

        return Pdf::loadView('attendance-students.pdf', [
            'attendanceStudent' => $attendanceStudent,
        ])
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }
}

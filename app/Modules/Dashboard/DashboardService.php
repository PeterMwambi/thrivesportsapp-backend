<?php

namespace App\Modules\Dashboard;

use App\Models\AttendanceStudent;
use App\Models\Coach;
use App\Models\Group;
use App\Models\School;
use App\Models\SessionPlan;
use App\Models\Student;

class DashboardService
{
    /**
     * Get administrator dashboard statistics.
     */
    public function statistics(): array
    {
        $attendance = AttendanceStudent::query()
            ->selectRaw(
                "COALESCE(SUM(JSON_LENGTH(students, '$.present')), 0) as present"
            )
            ->selectRaw(
                "COALESCE(SUM(JSON_LENGTH(students, '$.absent')), 0) as absent"
            )
            ->first();

        $present = (int) $attendance->present;
        $absent = (int) $attendance->absent;
        $total = $present + $absent;

        return [
            'schools_count' => School::query()->count(),
            'students_count' => Student::query()->count(),
            'coaches_count' => Coach::query()->count(),
            'groups_count' => Group::query()->count(),

            'attendance' => [
                'present' => $present,
                'absent' => $absent,
                'total' => $total,
                'percentage' => $total > 0
                    ? round(($present / $total) * 100, 1)
                    : 0,
            ],
        ];
    }

    /**
     * Get the latest attendance records.
     */
    public function recentAttendance()
    {
        return AttendanceStudent::query()
            ->with([
                'attendanceList.term',
                'attendanceList.group.school',
                'recordedBy',
            ])
            ->latest('created_at')
            ->limit(5)
            ->get();
    }

    /**
     * Get the latest session plans.
     */
    public function recentSessionPlans()
    {
        return SessionPlan::query()
            ->with([
                'coach',
                'group.school',
            ])
            ->latest('created_at')
            ->limit(5)
            ->get();
    }

    /**
     * Get the latest session plans for the coach.
     */
    public function coachRecentSessionPlans(Coach $coach)
    {
        return SessionPlan::query()
            ->where('coach_id', $coach->id)
            ->with([
                'coach',
                'group.school',
            ])
            ->latest('created_at')
            ->limit(5)
            ->get();
    }

    /**
     * Get all administrator dashboard data.
     */
    public function dashboard(): array
    {
        return [
            'statistics' => $this->statistics(),
            'recent_attendance' => $this->recentAttendance(),
            'recent_session_plans' => $this->recentSessionPlans(),
        ];
    }

    /**
     * Apply the coach's assigned-group scope to attendance records.
     */
    private function coachAttendanceQuery(Coach $coach)
    {
        return AttendanceStudent::query()
            ->whereHas(
                'attendanceList.group.coaches',
                fn($query) => $query->whereKey($coach->id)
            );
    }

    /**
     * Get coach dashboard statistics.
     *
     * Includes attendance recorded within the coach's assigned groups.
     */
    public function coachStatistics(Coach $coach): array
    {
        $attendance = $this->coachAttendanceQuery($coach)
            ->selectRaw(
                "COALESCE(SUM(JSON_LENGTH(students, '$.present')), 0) as present"
            )
            ->selectRaw(
                "COALESCE(SUM(JSON_LENGTH(students, '$.absent')), 0) as absent"
            )
            ->first();

        $present = (int) $attendance->present;
        $absent = (int) $attendance->absent;
        $total = $present + $absent;

        $assignedGroups = Group::query()
            ->whereHas(
                'coaches',
                fn($query) => $query->whereKey($coach->id)
            );

        return [
            'schools_count' => School::query()
                ->whereHas(
                    'groups.coaches',
                    fn($query) => $query->whereKey($coach->id)
                )
                ->count(),

            'groups_count' => (clone $assignedGroups)->count(),

            'students_count' => Student::query()
                ->whereHas(
                    'group.coaches',
                    fn($query) => $query->whereKey($coach->id)
                )
                ->count(),

            'attendance' => [
                'present' => $present,
                'absent' => $absent,
                'total' => $total,
                'percentage' => $total > 0
                    ? round(($present / $total) * 100, 1)
                    : 0,
            ],
        ];
    }

    /**
     * Get the latest attendance records personally recorded by the coach.
     */
    public function coachRecentAttendance(Coach $coach)
    {
        return $this->coachAttendanceQuery($coach)
            ->where('recorded_by', $coach->user_id)
            ->with([
                'attendanceList.term',
                'attendanceList.group.school',
                'recordedBy',
            ])
            ->latest('created_at')
            ->limit(5)
            ->get();
    }

    /**
     * Get all coach dashboard data.
     */
    public function coachDashboard(Coach $coach): array
    {
        return [
            'statistics' => $this->coachStatistics($coach),
            'recent_attendance' => $this->coachRecentAttendance($coach),
            'recent_session_plans' => $this->coachRecentSessionPlans($coach),
        ];
    }
}

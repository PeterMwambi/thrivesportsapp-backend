<?php

namespace Tests\Feature\Modules\Authorization;

use App\Models\AttendanceList;
use App\Models\AttendanceStudent;
use App\Models\Coach;
use App\Models\Group;
use App\Models\School;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AttendanceStudentPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_view_all_attendance_records(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);

        $this->assertTrue(
            Gate::forUser($administrator)->allows(
                'viewAny',
                AttendanceStudent::class
            )
        );
    }

    public function test_coach_with_profile_can_view_attendance_records(): void
    {
        [$coachUser] = $this->createCoach();

        $this->assertTrue(
            Gate::forUser($coachUser)->allows(
                'viewAny',
                AttendanceStudent::class
            )
        );
    }

    public function test_coach_can_view_attendance_record_for_assigned_group(): void
    {
        [$coachUser, $coach] = $this->createCoach();

        $group = $this->createGroup();
        $group->coaches()->attach($coach->id);

        $attendanceList = $this->createAttendanceList($group);
        $attendance = $this->createAttendanceRecord(
            $attendanceList,
            $coachUser
        );

        $this->assertTrue(
            Gate::forUser($coachUser)->allows('view', $attendance)
        );
    }

    public function test_coach_cannot_view_attendance_record_for_unassigned_group(): void
    {
        [$coachUser] = $this->createCoach();

        $attendanceList = $this->createAttendanceList();
        $attendance = $this->createAttendanceRecord(
            $attendanceList,
            $this->createUser(User::ROLE_ADMINISTRATOR)
        );

        $this->assertFalse(
            Gate::forUser($coachUser)->allows('view', $attendance)
        );
    }

    public function test_administrator_can_view_any_attendance_record(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);

        $attendanceList = $this->createAttendanceList();
        $attendance = $this->createAttendanceRecord(
            $attendanceList,
            $administrator
        );

        $this->assertTrue(
            Gate::forUser($administrator)->allows('view', $attendance)
        );
    }

    public function test_administrator_can_create_attendance_records(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);

        $this->assertTrue(
            Gate::forUser($administrator)->allows(
                'create',
                AttendanceStudent::class
            )
        );
    }

    public function test_coach_with_profile_can_create_attendance_records(): void
    {
        [$coachUser] = $this->createCoach();

        $this->assertTrue(
            Gate::forUser($coachUser)->allows(
                'create',
                AttendanceStudent::class
            )
        );
    }

    public function test_coach_can_record_attendance_for_assigned_group(): void
    {
        [$coachUser, $coach] = $this->createCoach();

        $group = $this->createGroup();
        $group->coaches()->attach($coach->id);

        $attendanceList = $this->createAttendanceList($group);

        $this->assertTrue(
            Gate::forUser($coachUser)->allows(
                'createForList',
                [AttendanceStudent::class, $attendanceList]
            )
        );
    }

    public function test_coach_cannot_record_attendance_for_unassigned_group(): void
    {
        [$coachUser] = $this->createCoach();

        $attendanceList = $this->createAttendanceList();

        $this->assertFalse(
            Gate::forUser($coachUser)->allows(
                'createForList',
                [AttendanceStudent::class, $attendanceList]
            )
        );
    }

    public function test_administrator_can_record_attendance_for_any_group(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);
        $attendanceList = $this->createAttendanceList();

        $this->assertTrue(
            Gate::forUser($administrator)->allows(
                'createForList',
                [AttendanceStudent::class, $attendanceList]
            )
        );
    }

    public function test_coach_can_update_attendance_they_recorded(): void
    {
        [$coachUser, $coach] = $this->createCoach();

        $group = $this->createGroup();

        $group->coaches()->attach($coach->id);

        $attendanceList = $this->createAttendanceList($group);

        $attendance = $this->createAttendanceRecord(
            $attendanceList,
            $coachUser
        );

        $this->assertTrue(
            Gate::forUser($coachUser)->allows('update', $attendance)
        );
    }

    public function test_coach_cannot_update_attendance_recorded_by_another_coach(): void
    {
        [$coachUser] = $this->createCoach();
        [$otherCoachUser] = $this->createCoach();

        $attendanceList = $this->createAttendanceList();
        $attendance = $this->createAttendanceRecord(
            $attendanceList,
            $otherCoachUser
        );

        $this->assertFalse(
            Gate::forUser($coachUser)->allows('update', $attendance)
        );
    }

    public function test_administrator_can_update_any_attendance_record(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);
        [$coachUser] = $this->createCoach();

        $attendanceList = $this->createAttendanceList();
        $attendance = $this->createAttendanceRecord(
            $attendanceList,
            $coachUser
        );

        $this->assertTrue(
            Gate::forUser($administrator)->allows('update', $attendance)
        );
    }

    public function test_only_administrator_can_delete_attendance_records(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);
        [$coachUser] = $this->createCoach();

        $attendanceList = $this->createAttendanceList();
        $attendance = $this->createAttendanceRecord(
            $attendanceList,
            $coachUser
        );

        $this->assertTrue(
            Gate::forUser($administrator)->allows('delete', $attendance)
        );

        $this->assertFalse(
            Gate::forUser($coachUser)->allows('delete', $attendance)
        );
    }

    private function createUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
        ]);
    }

    /**
     * @return array{0: User, 1: Coach}
     */
    private function createCoach(): array
    {
        $user = $this->createUser(User::ROLE_COACH);

        $coach = Coach::create([
            'user_id' => $user->id,
            'firstname' => 'John',
            'lastname' => 'Kamau',
        ]);

        return [$user, $coach];
    }

    private function createGroup(): Group
    {
        $school = School::create([
            'name' => 'Test School',
        ]);

        return Group::create([
            'school_id' => $school->id,
            'name' => 'Test Group',
        ]);
    }

    private function createAttendanceList(?Group $group = null): AttendanceList
    {
        $group ??= $this->createGroup();

        $term = Term::create([
            'name' => 'Term 1',
            'year' => 2026,
            'start_date' => '2026-01-05',
            'end_date' => '2026-04-03',
            'status' => 'active',
        ]);

        $creator = $this->createUser(User::ROLE_ADMINISTRATOR);

        return AttendanceList::create([
            'term_id' => $term->id,
            'group_id' => $group->id,
            'created_by' => $creator->id,
            'name' => 'Test Attendance List',
        ]);
    }

    private function createAttendanceRecord(
        AttendanceList $attendanceList,
        User $recorder
    ): AttendanceStudent {
        return AttendanceStudent::create([
            'attendance_list_id' => $attendanceList->id,
            'recorded_by' => $recorder->id,
            'date' => '2026-02-01',
            'students' => [
                'present' => ['Judy Wangari'],
                'absent' => ['John Kamau'],
            ],
        ]);
    }
}

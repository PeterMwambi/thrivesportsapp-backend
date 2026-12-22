<?php

namespace Tests\Feature\Modules\Authorization;

use App\Models\AttendanceList;
use App\Models\Coach;
use App\Models\Group;
use App\Models\School;
use App\Models\Term;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class AttendanceListPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_view_all_attendance_lists(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);

        $this->assertTrue(
            Gate::forUser($administrator)->allows(
                'viewAny',
                AttendanceList::class
            )
        );
    }

    public function test_coach_with_profile_can_view_attendance_list_listing(): void
    {
        [$coachUser] = $this->createCoach();

        $this->assertTrue(
            Gate::forUser($coachUser)->allows(
                'viewAny',
                AttendanceList::class
            )
        );
    }

    public function test_coach_without_profile_cannot_view_attendance_lists(): void
    {
        $coachUser = $this->createUser(User::ROLE_COACH);

        $this->assertFalse(
            Gate::forUser($coachUser)->allows(
                'viewAny',
                AttendanceList::class
            )
        );
    }

    public function test_administrator_can_view_any_attendance_list(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);
        $attendanceList = $this->createAttendanceList();

        $this->assertTrue(
            Gate::forUser($administrator)->allows(
                'view',
                $attendanceList
            )
        );
    }

    public function test_coach_can_view_attendance_list_for_assigned_group(): void
    {
        [$coachUser, $coach] = $this->createCoach();
        $group = $this->createGroup();

        $group->coaches()->attach($coach->id);

        $attendanceList = $this->createAttendanceList($group);

        $this->assertTrue(
            Gate::forUser($coachUser)->allows(
                'view',
                $attendanceList
            )
        );
    }

    public function test_coach_cannot_view_attendance_list_for_unassigned_group(): void
    {
        [$coachUser] = $this->createCoach();
        $group = $this->createGroup();

        $attendanceList = $this->createAttendanceList($group);

        $this->assertFalse(
            Gate::forUser($coachUser)->allows(
                'view',
                $attendanceList
            )
        );
    }

    public function test_only_administrator_can_create_attendance_lists(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);
        [$coachUser] = $this->createCoach();

        $this->assertTrue(
            Gate::forUser($administrator)->allows(
                'create',
                AttendanceList::class
            )
        );

        $this->assertFalse(
            Gate::forUser($coachUser)->allows(
                'create',
                AttendanceList::class
            )
        );
    }

    public function test_only_administrator_can_update_attendance_lists(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);
        [$coachUser] = $this->createCoach();

        $attendanceList = $this->createAttendanceList();

        $this->assertTrue(
            Gate::forUser($administrator)->allows(
                'update',
                $attendanceList
            )
        );

        $this->assertFalse(
            Gate::forUser($coachUser)->allows(
                'update',
                $attendanceList
            )
        );
    }

    public function test_only_administrator_can_delete_attendance_lists(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);
        [$coachUser] = $this->createCoach();

        $attendanceList = $this->createAttendanceList();

        $this->assertTrue(
            Gate::forUser($administrator)->allows(
                'delete',
                $attendanceList
            )
        );

        $this->assertFalse(
            Gate::forUser($coachUser)->allows(
                'delete',
                $attendanceList
            )
        );
    }

    public function test_only_administrator_can_restore_attendance_lists(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);
        [$coachUser] = $this->createCoach();

        $attendanceList = $this->createAttendanceList();

        $this->assertTrue(
            Gate::forUser($administrator)->allows(
                'restore',
                $attendanceList
            )
        );

        $this->assertFalse(
            Gate::forUser($coachUser)->allows(
                'restore',
                $attendanceList
            )
        );
    }

    public function test_only_administrator_can_force_delete_attendance_lists(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);
        [$coachUser] = $this->createCoach();

        $attendanceList = $this->createAttendanceList();

        $this->assertTrue(
            Gate::forUser($administrator)->allows(
                'forceDelete',
                $attendanceList
            )
        );

        $this->assertFalse(
            Gate::forUser($coachUser)->allows(
                'forceDelete',
                $attendanceList
            )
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
}

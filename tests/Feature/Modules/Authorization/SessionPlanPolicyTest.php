<?php

namespace Tests\Feature\Modules\Authorization;

use App\Models\Coach;
use App\Models\Group;
use App\Models\School;
use App\Models\SessionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SessionPlanPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_view_any_session_plan(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);

        $this->assertTrue(
            Gate::forUser($administrator)->allows('viewAny', SessionPlan::class)
        );
    }

    public function test_coach_with_profile_can_view_session_plan_listing(): void
    {
        [$coachUser] = $this->createCoach();

        $this->assertTrue(
            Gate::forUser($coachUser)->allows('viewAny', SessionPlan::class)
        );
    }

    public function test_administrator_can_view_any_session_plan_record(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);
        [, $coach] = $this->createCoach();
        $sessionPlan = $this->createSessionPlan($coach);

        $this->assertTrue(
            Gate::forUser($administrator)->allows('view', $sessionPlan)
        );
    }

    public function test_coach_can_view_their_own_session_plan(): void
    {
        [$coachUser, $coach] = $this->createCoach();
        $sessionPlan = $this->createSessionPlan($coach);

        $this->assertTrue(
            Gate::forUser($coachUser)->allows('view', $sessionPlan)
        );
    }

    public function test_coach_cannot_view_another_coachs_session_plan(): void
    {
        [$coachUser] = $this->createCoach();
        [, $otherCoach] = $this->createCoach();

        $sessionPlan = $this->createSessionPlan($otherCoach);

        $this->assertFalse(
            Gate::forUser($coachUser)->allows('view', $sessionPlan)
        );
    }

    public function test_coach_can_create_session_plan_for_assigned_group(): void
    {
        [$coachUser, $coach] = $this->createCoach();
        $group = $this->createGroup();

        $group->coaches()->attach($coach->id);

        $this->assertTrue(
            Gate::forUser($coachUser)->allows(
                'createForGroup',
                [SessionPlan::class, $group]
            )
        );
    }

    public function test_coach_cannot_create_session_plan_for_unassigned_group(): void
    {
        [$coachUser] = $this->createCoach();
        $group = $this->createGroup();

        $this->assertFalse(
            Gate::forUser($coachUser)->allows(
                'createForGroup',
                [SessionPlan::class, $group]
            )
        );
    }

    public function test_coach_without_profile_cannot_create_session_plan(): void
    {
        $coachUser = $this->createUser(User::ROLE_COACH);

        $this->assertFalse(
            Gate::forUser($coachUser)->allows('create', SessionPlan::class)
        );
    }

    public function test_administrator_can_create_session_plan_for_any_group(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);
        $group = $this->createGroup();

        $this->assertTrue(
            Gate::forUser($administrator)->allows(
                'createForGroup',
                [SessionPlan::class, $group]
            )
        );
    }

    public function test_coach_can_update_and_delete_their_own_session_plan(): void
    {
        [$coachUser, $coach] = $this->createCoach();
        $sessionPlan = $this->createSessionPlan($coach);

        $gate = Gate::forUser($coachUser);

        $this->assertTrue($gate->allows('update', $sessionPlan));
        $this->assertTrue($gate->allows('delete', $sessionPlan));
    }

    public function test_coach_cannot_update_or_delete_another_coachs_session_plan(): void
    {
        [$coachUser] = $this->createCoach();
        [, $otherCoach] = $this->createCoach();

        $sessionPlan = $this->createSessionPlan($otherCoach);
        $gate = Gate::forUser($coachUser);

        $this->assertFalse($gate->allows('update', $sessionPlan));
        $this->assertFalse($gate->allows('delete', $sessionPlan));
    }

    public function test_only_administrator_can_permanently_delete_session_plan(): void
    {
        $administrator = $this->createUser(User::ROLE_ADMINISTRATOR);
        [$coachUser, $coach] = $this->createCoach();

        $sessionPlan = $this->createSessionPlan($coach);

        $this->assertTrue(
            Gate::forUser($administrator)->allows('forceDelete', $sessionPlan)
        );

        $this->assertFalse(
            Gate::forUser($coachUser)->allows('forceDelete', $sessionPlan)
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

    private function createSessionPlan(Coach $coach): SessionPlan
    {
        $group = $this->createGroup();

        return SessionPlan::create([
            'coach_id' => $coach->id,
            'group_id' => $group->id,
            'topic' => 'Basic Skills',
            'category' => 'Training',
        ]);
    }
}

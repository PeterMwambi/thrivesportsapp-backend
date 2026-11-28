<?php

namespace Tests\Feature\Modules\Authorization;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['auth:sanctum', 'role:administrator'])
            ->get('/api/v1/__tests/administrator', function () {
                return response()->json([
                    'message' => 'Administrator access granted.',
                ]);
            });

        Route::middleware(['auth:sanctum', 'role:coach'])
            ->get('/api/v1/__tests/coach', function () {
                return response()->json([
                    'message' => 'Coach access granted.',
                ]);
            });

        Route::middleware(['auth:sanctum', 'role:administrator,coach'])
            ->get('/api/v1/__tests/shared', function () {
                return response()->json([
                    'message' => 'Access granted.',
                ]);
            });
    }

    public function test_administrator_can_access_administrator_routes(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMINISTRATOR,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/__tests/administrator')
            ->assertOk()
            ->assertJson([
                'message' => 'Administrator access granted.',
            ]);
    }

    public function test_coach_cannot_access_administrator_routes(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_COACH,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/__tests/administrator')
            ->assertForbidden();
    }

    public function test_coach_can_access_coach_routes(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_COACH,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/__tests/coach')
            ->assertOk()
            ->assertJson([
                'message' => 'Coach access granted.',
            ]);
    }

    public function test_administrator_cannot_access_coach_only_routes(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMINISTRATOR,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/__tests/coach')
            ->assertForbidden();
    }

    public function test_both_roles_can_access_shared_routes(): void
    {
        foreach (
            [
                User::ROLE_ADMINISTRATOR,
                User::ROLE_COACH,
            ] as $role
        ) {
            $user = User::factory()->create([
                'role' => $role,
            ]);

            $this->actingAs($user)
                ->getJson('/api/v1/__tests/shared')
                ->assertOk()
                ->assertJson([
                    'message' => 'Access granted.',
                ]);
        }
    }

    public function test_unauthenticated_user_cannot_access_role_protected_routes(): void
    {
        $this->getJson('/api/v1/__tests/administrator')
            ->assertUnauthorized();
    }
}

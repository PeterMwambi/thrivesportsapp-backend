<?php

namespace Tests\Feature\Modules\Authorization;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ReadOnlyAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::match([
            'GET',
            'HEAD',
            'OPTIONS',
            'POST',
            'PUT',
            'PATCH',
            'DELETE',
        ], '/api/v1/__tests/read-only', function () {
            return response()->json([
                'message' => 'Access granted.',
            ]);
        })->middleware([
            'auth:sanctum',
            'role:administrator,coach',
            'read.only',
        ]);
    }

    public function test_administrator_can_perform_read_operations(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMINISTRATOR,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/__tests/read-only')
            ->assertOk();
    }

    public function test_administrator_can_perform_write_operations(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_ADMINISTRATOR,
        ]);

        foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
            $this->actingAs($user)
                ->json($method, '/api/v1/__tests/read-only')
                ->assertOk();
        }
    }

    public function test_coach_can_perform_get_requests(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_COACH,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/__tests/read-only')
            ->assertOk();
    }

    public function test_coach_can_perform_head_requests(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_COACH,
        ]);

        $this->actingAs($user)
            ->call('HEAD', '/api/v1/__tests/read-only')
            ->assertOk();
    }

    public function test_coach_can_perform_options_requests(): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_COACH,
        ]);

        $this->actingAs($user)
            ->call('OPTIONS', '/api/v1/__tests/read-only')
            ->assertOk();
    }

    public function test_coach_cannot_perform_post_requests(): void
    {
        $this->assertCoachWriteRequestForbidden('POST');
    }

    public function test_coach_cannot_perform_put_requests(): void
    {
        $this->assertCoachWriteRequestForbidden('PUT');
    }

    public function test_coach_cannot_perform_patch_requests(): void
    {
        $this->assertCoachWriteRequestForbidden('PATCH');
    }

    public function test_coach_cannot_perform_delete_requests(): void
    {
        $this->assertCoachWriteRequestForbidden('DELETE');
    }

    public function test_unauthenticated_user_cannot_access_read_only_routes(): void
    {
        $this->getJson('/api/v1/__tests/read-only')
            ->assertUnauthorized();
    }

    private function assertCoachWriteRequestForbidden(string $method): void
    {
        $user = User::factory()->create([
            'role' => User::ROLE_COACH,
        ]);

        $this->actingAs($user)
            ->json($method, '/api/v1/__tests/read-only')
            ->assertForbidden();
    }
}

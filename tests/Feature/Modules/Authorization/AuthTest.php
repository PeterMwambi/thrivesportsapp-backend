<?php

namespace Tests\Feature\Modules\Authorization;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private const LOGIN_URL = '/api/v1/auth/login';
    private const LOGOUT_URL = '/api/v1/auth/logout';
    private const USER_URL = '/api/v1/auth/user';
    private const CHANGE_PASSWORD_URL = '/api/v1/auth/change-password';

    private const PROTECTED_TEST_URL = '/api/v1/__tests/protected';

    protected function setUp(): void
    {
        parent::setUp();

        // Register the test frontend as a stateful Sanctum domain.
        $this->app['config']->set(
            'sanctum.stateful',
            array_values(array_unique(array_merge(
                config('sanctum.stateful', []),
                ['localhost:5500']
            )))
        );

        // Simulate requests coming from the Next.js frontend.
        $this->withHeaders([
            'Origin' => 'http://localhost:5500',
            'Referer' => 'http://localhost:5500/',
            'Accept' => 'application/json',
        ]);

        // Temporary protected endpoint for testing the
        // forced-password-change middleware.
        Route::middleware([
            'auth:sanctum',
            'password.changed',
        ])->get(self::PROTECTED_TEST_URL, function () {
            return response()->json([
                'message' => 'Protected resource accessed.',
            ]);
        });
    }

    private function createAdministrator(
        bool $mustChangePassword = false
    ): User {
        return User::factory()->create([
            'name' => 'Test Administrator',
            'email' => 'admin@example.com',
            'password' => Hash::make('AdminPassword123'),
            'role' => User::ROLE_ADMINISTRATOR,
            'email_verified_at' => now(),
            'must_change_password' => $mustChangePassword,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Login Tests
    |--------------------------------------------------------------------------
    */

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = $this->createAdministrator();

        $response = $this->postJson(self::LOGIN_URL, [
            'email' => $user->email,
            'password' => 'AdminPassword123',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role', User::ROLE_ADMINISTRATOR)
            ->assertJsonPath('data.must_change_password', false);

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_user_cannot_login_with_an_incorrect_password(): void
    {
        $user = $this->createAdministrator();

        $response = $this->postJson(self::LOGIN_URL, [
            'email' => $user->email,
            'password' => 'WrongPassword123',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest('web');
    }

    public function test_user_cannot_login_with_an_unregistered_email(): void
    {
        $response = $this->postJson(self::LOGIN_URL, [
            'email' => 'unknown@example.com',
            'password' => 'AdminPassword123',
        ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest('web');
    }

    public function test_login_requires_email_and_password(): void
    {
        $response = $this->postJson(self::LOGIN_URL, []);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email',
                'password',
            ]);

        $this->assertGuest('web');
    }

    /*
    |--------------------------------------------------------------------------
    | Authenticated User Tests
    |--------------------------------------------------------------------------
    */

    public function test_authenticated_user_can_retrieve_their_details(): void
    {
        $user = $this->createAdministrator();

        $response = $this
            ->actingAs($user, 'web')
            ->getJson(self::USER_URL);

        $response
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role', User::ROLE_ADMINISTRATOR);
    }

    public function test_unauthenticated_user_cannot_retrieve_user_details(): void
    {
        $response = $this->getJson(self::USER_URL);

        $response->assertUnauthorized();
    }

    /*
    |--------------------------------------------------------------------------
    | Logout Tests
    |--------------------------------------------------------------------------
    */

    public function test_authenticated_user_can_logout(): void
    {
        $user = $this->createAdministrator();

        $response = $this
            ->actingAs($user, 'web')
            ->postJson(self::LOGOUT_URL);

        $response->assertOk();

        $this->assertGuest('web');
    }

    public function test_unauthenticated_user_cannot_logout(): void
    {
        $response = $this->postJson(self::LOGOUT_URL);

        $response->assertUnauthorized();
    }

    /*
    |--------------------------------------------------------------------------
    | Change Password Tests
    |--------------------------------------------------------------------------
    */

    public function test_authenticated_user_can_change_password(): void
    {
        $user = $this->createAdministrator(
            mustChangePassword: true
        );

        $response = $this
            ->actingAs($user, 'web')
            ->postJson(self::CHANGE_PASSWORD_URL, [
                'current_password' => 'AdminPassword123',
                'new_password' => 'NewAdminPassword456',
                'new_password_confirmation' => 'NewAdminPassword456',
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.must_change_password', false);

        $user->refresh();

        $this->assertTrue(
            Hash::check('NewAdminPassword456', $user->password)
        );

        $this->assertFalse($user->must_change_password);

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_user_cannot_change_password_with_incorrect_current_password(): void
    {
        $user = $this->createAdministrator(
            mustChangePassword: true
        );

        $response = $this
            ->actingAs($user, 'web')
            ->postJson(self::CHANGE_PASSWORD_URL, [
                'current_password' => 'WrongPassword123',
                'new_password' => 'NewAdminPassword456',
                'new_password_confirmation' => 'NewAdminPassword456',
            ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $user->refresh();

        $this->assertTrue(
            Hash::check('AdminPassword123', $user->password)
        );

        $this->assertTrue($user->must_change_password);
    }

    public function test_new_password_confirmation_must_match(): void
    {
        $user = $this->createAdministrator();

        $response = $this
            ->actingAs($user, 'web')
            ->postJson(self::CHANGE_PASSWORD_URL, [
                'current_password' => 'AdminPassword123',
                'new_password' => 'NewAdminPassword456',
                'new_password_confirmation' => 'DifferentPassword456',
            ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('new_password');
    }

    public function test_new_password_must_be_different_from_current_password(): void
    {
        $user = $this->createAdministrator();

        $response = $this
            ->actingAs($user, 'web')
            ->postJson(self::CHANGE_PASSWORD_URL, [
                'current_password' => 'AdminPassword123',
                'new_password' => 'AdminPassword123',
                'new_password_confirmation' => 'AdminPassword123',
            ]);

        $response
            ->assertUnprocessable()
            ->assertJsonValidationErrors('new_password');
    }

    /*
    |--------------------------------------------------------------------------
    | Forced Password Change Tests
    |--------------------------------------------------------------------------
    */

    public function test_user_must_change_password_before_accessing_protected_endpoints(): void
    {
        $user = $this->createAdministrator(
            mustChangePassword: true
        );

        $response = $this
            ->actingAs($user, 'web')
            ->getJson(self::PROTECTED_TEST_URL);

        $response->assertForbidden();
    }

    public function test_user_can_access_protected_endpoints_after_changing_password(): void
    {
        $user = $this->createAdministrator(
            mustChangePassword: true
        );

        $this->actingAs($user, 'web');

        $this->postJson(self::CHANGE_PASSWORD_URL, [
            'current_password' => 'AdminPassword123',
            'new_password' => 'NewAdminPassword456',
            'new_password_confirmation' => 'NewAdminPassword456',
        ])->assertOk();

        $response = $this->getJson(self::PROTECTED_TEST_URL);

        $response
            ->assertOk()
            ->assertJson([
                'message' => 'Protected resource accessed.',
            ]);
    }

    public function test_user_can_logout_without_changing_password(): void
    {
        $user = $this->createAdministrator(
            mustChangePassword: true
        );

        $response = $this
            ->actingAs($user, 'web')
            ->postJson(self::LOGOUT_URL);

        $response->assertOk();

        $this->assertGuest('web');
    }

    public function test_user_can_access_password_change_endpoint_while_password_change_is_required(): void
    {
        $user = $this->createAdministrator(
            mustChangePassword: true
        );

        $response = $this
            ->actingAs($user, 'web')
            ->postJson(self::CHANGE_PASSWORD_URL, [
                'current_password' => 'AdminPassword123',
                'new_password' => 'NewAdminPassword456',
                'new_password_confirmation' => 'NewAdminPassword456',
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.must_change_password', false);
    }
}

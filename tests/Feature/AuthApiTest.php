<?php

namespace Tests\Feature;

use App\Modules\Identity\Models\RefreshToken;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // database/migrations + database/seeders sob run
        $this->seed();
    }

    protected function loginUser(string $email, string $password = 'password'): array
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => $email,
            'password' => $password,
        ]);

        $response
            ->assertStatus(200)
            ->assertJsonStructure([
                'access_token',
                'refresh_token',
                'user' => ['id', 'email'],
            ]);

        return [
            'access'  => $response->json('access_token'),
            'refresh' => $response->json('refresh_token'),
        ];
    }

    public function test_register_creates_customer_by_default(): void
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'New Customer',
            'email'                 => 'newcustomer@example.com',
            'password'              => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', [
            'email' => 'newcustomer@example.com',
        ]);
    }

    public function test_public_registration_cannot_grant_a_staff_role(): void
    {
        $this->postJson('/api/v1/auth/register', [
            'name'                  => 'Wants Admin',
            'email'                 => 'wants-admin@example.com',
            'password'              => 'password',
            'password_confirmation' => 'password',
            'role'                  => 'admin',
        ])->assertStatus(201);

        $user = User::where('email', 'wants-admin@example.com')->firstOrFail();
        $this->assertSame(['customer'], $user->roles->pluck('slug')->all());
    }

    public function test_admin_can_login_and_receive_tokens(): void
    {
        $tokens = $this->loginUser('admin@example.com');

        $this->assertNotEmpty($tokens['access']);
        $this->assertNotEmpty($tokens['refresh']);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => 'admin@example.com',
            'password' => 'wrong-password',
        ]);

        $this->assertTrue(in_array($response->status(), [401, 422]));
    }

    public function test_refresh_token_returns_new_access_token(): void
    {
        $tokens = $this->loginUser('admin@example.com');

        $response = $this->postJson('/api/v1/auth/refresh', [
            'refresh_token' => $tokens['refresh'],
        ]);

        $response
            ->assertStatus(200)
            ->assertJsonStructure([
                'access_token',
                'refresh_token',
                'user' => ['id', 'email'],
            ]);
    }

    public function test_logout_revokes_refresh_token(): void
    {
        $tokens = $this->loginUser('admin@example.com');

        $response = $this->postJson('/api/v1/auth/logout', [
            'refresh_token' => $tokens['refresh'],
        ], [
            'Authorization' => 'Bearer ' . $tokens['access'],
        ]);

        $response->assertStatus(200);

        $this->assertTrue(
            RefreshToken::where('token', $tokens['refresh'])
                ->where('is_revoked', true)
                ->exists()
        );
    }

    public function test_inactive_user_cannot_login(): void
    {
        /** @var User $user */
        $user = User::where('email', 'customer@example.com')->firstOrFail();
        $user->is_active = false;
        $user->save();

        $response = $this->postJson('/api/v1/auth/login', [
            'email'    => 'customer@example.com',
            'password' => 'password',
        ]);

        $this->assertTrue(in_array($response->status(), [401, 422]));
    }
}

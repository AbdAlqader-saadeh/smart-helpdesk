<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private string $strongPassword = 'StrongPassword123!';

    public function test_user_can_register_as_customer_and_receives_token(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Sara Ali',
            'email' => 'Sara@Example.com',
            'password' => $this->strongPassword,
            'password_confirmation' => $this->strongPassword,
        ]);

        $response->assertCreated()
            ->assertJsonPath('user.name', 'Sara Ali')
            ->assertJsonPath('user.email', 'sara@example.com')
            ->assertJsonPath('user.role', User::ROLE_CUSTOMER)
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonMissingPath('user.password');

        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseHas('users', [
            'email' => 'sara@example.com',
            'role' => User::ROLE_CUSTOMER,
        ]);

        $token = PersonalAccessToken::firstOrFail();
        $this->assertNotNull($token->expires_at);
    }

    public function test_register_rejects_role_field_even_when_null(): void
    {
        $this->postJson('/api/register', [
            'name' => 'Escalator',
            'email' => 'escalator@example.com',
            'password' => $this->strongPassword,
            'password_confirmation' => $this->strongPassword,
            'role' => User::ROLE_ADMIN,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);

        $this->postJson('/api/register', [
            'name' => 'Null Role',
            'email' => 'nullrole@example.com',
            'password' => $this->strongPassword,
            'password_confirmation' => $this->strongPassword,
            'role' => null,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['role']);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_register_rejects_duplicate_email(): void
    {
        User::factory()->create(['email' => 'dup@example.com']);

        $this->postJson('/api/register', [
            'name' => 'Duplicate',
            'email' => 'DUP@example.com',
            'password' => $this->strongPassword,
            'password_confirmation' => $this->strongPassword,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => $this->strongPassword,
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'LOGIN@example.com',
            'password' => $this->strongPassword,
            'device_name' => 'phpunit',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('token_type', 'Bearer');

        $token = (string) $response->json('token');

        Auth::forgetGuards();
        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'login@example.com',
            'password' => $this->strongPassword,
        ]);

        $this->postJson('/api/login', [
            'email' => 'login@example.com',
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_authenticated_user_can_logout_and_revoke_only_current_token(): void
    {
        $user = User::factory()->create();
        $tokenToRevoke = $user->createToken('first')->plainTextToken;
        $otherToken = $user->createToken('second')->plainTextToken;

        $this->withToken($tokenToRevoke)
            ->postJson('/api/logout')
            ->assertNoContent();

        $this->assertSame(1, PersonalAccessToken::count());

        Auth::forgetGuards();
        $this->withToken($tokenToRevoke)
            ->getJson('/api/user')
            ->assertUnauthorized();

        Auth::forgetGuards();
        $this->withToken($otherToken)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }

    public function test_logout_requires_authentication(): void
    {
        $this->postJson('/api/logout')->assertUnauthorized();
    }
}

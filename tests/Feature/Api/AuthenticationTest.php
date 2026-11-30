<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_issues_a_token_and_hashes_the_password(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Alex',
            'email' => 'ALEX@example.com',
            'password' => 'password123',
            'device_name' => 'phone',
        ])->assertCreated()->assertJsonPath('user.email', 'alex@example.com')
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonMissingPath('user.password');

        $this->assertTrue(Hash::check('password123', User::firstOrFail()->password));
        $this->withToken($response->json('token'))->getJson('/api/v1/me')
            ->assertOk()->assertJsonPath('user.name', 'Alex');
    }

    public function test_registration_validates_input_and_normalizes_email_uniqueness(): void
    {
        User::factory()->create(['email' => 'alex@example.com']);

        $this->postJson('/api/v1/register', [
            'name' => '',
            'email' => 'ALEX@example.com',
            'password' => 'short',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'password', 'device_name']);
    }

    public function test_login_and_logout_revoke_only_the_current_token(): void
    {
        $user = User::factory()->create(['email' => 'alex@example.com', 'password' => 'password123']);
        $otherToken = $user->createToken('other')->plainTextToken;
        $token = $this->postJson('/api/v1/login', [
            'email' => 'ALEX@example.com',
            'password' => 'password123',
            'device_name' => 'phone',
        ])->assertOk()->json('token');

        $this->withToken($token)->postJson('/api/v1/logout')->assertNoContent();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($otherToken)->getJson('/api/v1/me')->assertOk();
    }

    public function test_bcrypt_password_byte_limit_is_validated(): void
    {
        $this->postJson('/api/v1/register', [
            'name' => 'Alex',
            'email' => 'alex@example.com',
            'password' => str_repeat('é', 37),
            'device_name' => 'phone',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_login_rejects_bad_credentials_and_protected_routes_require_authentication(): void
    {
        User::factory()->create(['email' => 'alex@example.com', 'password' => 'password123']);

        $this->postJson('/api/v1/login', [
            'email' => 'alex@example.com',
            'password' => 'incorrect',
            'device_name' => 'phone',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->postJson('/api/v1/logout')->assertUnauthorized();
    }

    public function test_authentication_requests_are_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/login', [])->assertUnprocessable();
        }

        $this->postJson('/api/v1/login', [])->assertTooManyRequests();
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function registerPayload(array $override = []): array
    {
        return array_merge([
            'name' => 'Sara',
            'phone' => '0933333333',
            'password' => 'secret123',
            'location' => 'Damascus',
        ], $override);
    }

    public function test_user_can_register_and_gets_a_token(): void
    {
        $this->postJson('/api/register', $this->registerPayload())
            ->assertCreated()
            ->assertJsonPath('data.user.role', 'user')
            ->assertJsonPath('status', true)
            ->assertJsonStructure(['status', 'message', 'data' => ['user' => ['id', 'phone'], 'token']]);

        $this->assertDatabaseHas('users', ['phone' => '0933333333', 'role' => 'user']);
    }

    public function test_password_is_stored_hashed(): void
    {
        $this->postJson('/api/register', $this->registerPayload())->assertCreated();

        $this->assertNotSame('secret123', User::first()->password);
    }

    public function test_phone_must_be_unique(): void
    {
        User::factory()->create(['phone' => '0933333333']);

        $this->postJson('/api/register', $this->registerPayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');
    }

    public function test_role_sent_by_the_client_is_ignored(): void
    {
        $this->postJson('/api/register', $this->registerPayload(['role' => 'admin']))->assertCreated();

        $this->assertDatabaseHas('users', ['phone' => '0933333333', 'role' => 'user']);
    }

    public function test_user_can_login_and_logout(): void
    {
        User::factory()->create(['phone' => '0944444444', 'password' => 'secret123']);

        $token = $this->postJson('/api/login', ['phone' => '0944444444', 'password' => 'secret123'])
            ->assertOk()
            ->json('data.token');

        $this->withToken($token)->getJson('/api/profile')->assertOk();

        $this->withToken($token)->postJson('/api/logout')->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        User::factory()->create(['phone' => '0944444444', 'password' => 'secret123']);

        $this->postJson('/api/login', ['phone' => '0944444444', 'password' => 'wrong'])
            ->assertUnauthorized();
    }

    public function test_admin_can_login_too(): void
    {
        User::factory()->admin()->create(['phone' => '0955555555', 'password' => 'admin1234']);

        $this->postJson('/api/login', ['phone' => '0955555555', 'password' => 'admin1234'])
            ->assertOk()
            ->assertJsonPath('data.user.role', 'admin');
    }

    public function test_profile_requires_authentication(): void
    {
        $this->getJson('/api/profile')->assertUnauthorized();
    }

    public function test_user_can_update_profile(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/profile', ['name' => 'New Name', 'location' => 'Aleppo'])
            ->assertOk()
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.location', 'Aleppo');
    }

    public function test_borrower_cannot_use_admin_routes(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/admin/orders')->assertForbidden();
    }

    public function test_messages_follow_the_accept_language_header(): void
    {
        $response = $this->withHeader('Accept-Language', 'ar')
            ->postJson('/api/login', ['phone' => '0900000000', 'password' => 'nope']);

        $response->assertUnauthorized()
            ->assertJsonPath('message', __('messages.invalid_credentials', [], 'ar'));
    }
}

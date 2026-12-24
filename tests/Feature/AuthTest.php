<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_log_in_and_fetch_own_data(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('email', $user->email);

        $this->getJson('/api/user')->assertOk()->assertJsonPath('id', $user->id);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'E-mail ou senha incorretos.');

        $this->assertGuest();
    }

    public function test_validation_errors_are_in_portuguese(): void
    {
        $this->postJson('/api/login', ['password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'O campo e-mail é obrigatório.');
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/logout')
            ->assertNoContent();

        $this->assertGuest();
    }

    public function test_guest_cannot_fetch_user(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }
}

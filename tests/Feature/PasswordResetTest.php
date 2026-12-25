<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_mailed_with_the_spa_url(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->postJson('/api/forgot-password', ['email' => $user->email])->assertNoContent();

        Notification::assertSentTo($user, ResetPassword::class, function ($n) use ($user) {
            return str_contains($n->toMail($user)->actionUrl, '/redefinir-senha/'.$n->token.'?email=');
        });
    }

    public function test_reset_link_ignores_a_forged_host(): void
    {
        config(['app.url' => 'https://app.example']);
        Notification::fake();
        $user = User::factory()->create();

        // Absolute URL: the test client would overwrite a bare Host header.
        $this->postJson('http://evil.example/api/forgot-password', ['email' => $user->email])->assertNoContent();

        Notification::assertSentTo($user, ResetPassword::class, function ($n) use ($user) {
            $this->assertStringStartsWith('https://app.example/redefinir-senha/', $n->toMail($user)->actionUrl);

            return true;
        });
    }

    public function test_reset_email_is_entirely_in_portuguese(): void
    {
        $user = User::factory()->create();

        $html = (string) (new ResetPassword('token'))->toMail($user)->render();

        $this->assertStringContainsString('Olá!', $html);
        $this->assertStringContainsString('Atenciosamente,', $html);
        $this->assertStringContainsString('não funcionar, copie e cole o endereço abaixo no navegador:', $html);
        $this->assertStringContainsString('Todos os direitos reservados.', $html);
    }

    public function test_unknown_email_gets_the_same_answer_and_no_mail(): void
    {
        Notification::fake();

        $this->postJson('/api/forgot-password', ['email' => 'ninguem@example.com'])->assertNoContent();

        Notification::assertNothingSent();
    }

    public function test_forgot_password_requires_a_valid_email(): void
    {
        $this->postJson('/api/forgot-password', ['email' => 'x'])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ])->assertNoContent();

        $this->assertTrue(Hash::check('nova-senha-123', $user->fresh()->password));
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'nova-senha-123'])->assertOk();
    }

    public function test_token_is_single_use(): void
    {
        $user = User::factory()->create();
        $payload = [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'nova-senha-123',
            'password_confirmation' => 'nova-senha-123',
        ];

        $this->postJson('/api/reset-password', $payload)->assertNoContent();
        $this->postJson('/api/reset-password', $payload)->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_invalid_token_or_weak_password_changes_nothing(): void
    {
        $user = User::factory()->create();
        $old = $user->password;

        $this->postJson('/api/reset-password', [
            'token' => 'invalido', 'email' => $user->email,
            'password' => 'nova-senha-123', 'password_confirmation' => 'nova-senha-123',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->postJson('/api/reset-password', [
            'token' => Password::createToken($user), 'email' => $user->email,
            'password' => 'curta', 'password_confirmation' => 'curta',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        $this->assertSame($old, $user->fresh()->password);
    }

    public function test_signed_in_users_cannot_use_the_endpoints(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/forgot-password', ['email' => $user->email])->assertStatus(302)->assertRedirect();
    }
}

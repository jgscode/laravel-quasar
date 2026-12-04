<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PasskeyTest extends TestCase
{
    use RefreshDatabase;

    private function passkeyFor(User $user, string $id, ?string $alias = null): void
    {
        $user->makeWebAuthnCredential([
            'id' => $id,
            'alias' => $alias,
            'user_id' => (string) Str::uuid(),
            'counter' => 0,
            'rp_id' => 'localhost',
            'origin' => 'http://localhost',
            'transports' => null,
            'aaguid' => '00000000-0000-0000-0000-000000000000',
            'public_key' => 'key',
            'attestation_format' => 'none',
        ])->save();
    }

    public function test_guest_can_get_login_options(): void
    {
        $this->postJson('/api/passkeys/login/options')
            ->assertOk()
            ->assertJsonStructure(['challenge']);
    }

    public function test_login_options_are_not_for_signed_in_users(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/passkeys/login/options')
            ->assertRedirect();
    }

    public function test_login_with_invalid_assertion_fails(): void
    {
        $this->postJson('/api/passkeys/login/options')->assertOk();

        $this->postJson('/api/passkeys/login', [
            'id' => 'x',
            'rawId' => 'x',
            'type' => 'public-key',
            'response' => [
                'authenticatorData' => 'x',
                'clientDataJSON' => 'x',
                'signature' => 'x',
            ],
        ])->assertUnprocessable();

        $this->assertGuest();
    }

    public function test_management_requires_authentication(): void
    {
        $this->getJson('/api/account/passkeys')->assertUnauthorized();
        $this->postJson('/api/account/passkeys/options')->assertUnauthorized();
        $this->deleteJson('/api/account/passkeys/abc')->assertUnauthorized();
    }

    public function test_user_gets_registration_options(): void
    {
        $this->actingAs(User::factory()->create())
            ->postJson('/api/account/passkeys/options')
            ->assertOk()
            ->assertJsonStructure(['challenge', 'rp', 'user']);
    }

    public function test_user_lists_only_own_passkeys(): void
    {
        $user = User::factory()->create();
        $this->passkeyFor($user, 'mine', 'Notebook');
        $this->passkeyFor(User::factory()->create(), 'theirs');

        $this->actingAs($user)
            ->getJson('/api/account/passkeys')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', 'mine')
            ->assertJsonPath('0.alias', 'Notebook');
    }

    public function test_user_can_delete_own_passkey(): void
    {
        $user = User::factory()->create();
        $this->passkeyFor($user, 'mine');

        $this->actingAs($user)->deleteJson('/api/account/passkeys/mine')->assertNoContent();

        $this->assertSame(0, $user->webAuthnCredentials()->count());
    }

    public function test_user_cannot_delete_another_users_passkey(): void
    {
        $owner = User::factory()->create();
        $this->passkeyFor($owner, 'theirs');

        $this->actingAs(User::factory()->create())
            ->deleteJson('/api/account/passkeys/theirs')
            ->assertNotFound();

        $this->assertSame(1, $owner->webAuthnCredentials()->count());
    }

    public function test_password_login_still_works(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk();
    }
}

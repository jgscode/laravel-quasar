<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_account_endpoints(): void
    {
        $this->putJson('/api/account/profile', ['name' => 'X'])->assertUnauthorized();
        $this->getJson('/api/account/sessions')->assertUnauthorized();
    }

    public function test_user_can_update_name(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson('/api/account/profile', ['name' => 'Novo Nome'])
            ->assertOk()
            ->assertJsonPath('name', 'Novo Nome');

        $this->assertSame('Novo Nome', $user->fresh()->name);
    }

    public function test_email_change_requires_current_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson('/api/account/email', ['email' => 'new@example.com', 'current_password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->actingAs($user)
            ->putJson('/api/account/email', ['email' => 'new@example.com', 'current_password' => 'password'])
            ->assertOk();

        $this->assertSame('new@example.com', $user->fresh()->email);
    }

    public function test_email_must_be_unique(): void
    {
        $other = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->putJson('/api/account/email', ['email' => $other->email, 'current_password' => 'password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_user_can_change_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson('/api/account/password', [
                'current_password' => 'password',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
                'logout_other_sessions' => true,
            ])
            ->assertNoContent();

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
    }

    public function test_password_change_requires_current_password_and_confirmation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson('/api/account/password', [
                'current_password' => 'wrong',
                'password' => 'new-password-123',
                'password_confirmation' => 'different',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['current_password', 'password']);
    }

    public function test_user_lists_only_own_sessions(): void
    {
        $user = User::factory()->create();
        $this->insertSession('mine', $user->id);
        $this->insertSession('theirs', User::factory()->create()->id);

        $this->actingAs($user)
            ->getJson('/api/account/sessions')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', 'mine')
            ->assertJsonPath('0.is_current', false);
    }

    public function test_user_can_revoke_own_session_but_not_anothers(): void
    {
        $user = User::factory()->create();
        $this->insertSession('mine', $user->id);
        $this->insertSession('theirs', User::factory()->create()->id);

        $this->actingAs($user)->deleteJson('/api/account/sessions/theirs')->assertNoContent();
        $this->assertDatabaseHas('sessions', ['id' => 'theirs']);

        $this->actingAs($user)->deleteJson('/api/account/sessions/mine')->assertNoContent();
        $this->assertDatabaseMissing('sessions', ['id' => 'mine']);
    }

    public function test_user_can_revoke_all_other_sessions(): void
    {
        $user = User::factory()->create();
        $this->insertSession('a', $user->id);
        $this->insertSession('b', $user->id);
        $this->insertSession('theirs', User::factory()->create()->id);

        $this->actingAs($user)->deleteJson('/api/account/sessions')->assertNoContent();

        $this->assertDatabaseMissing('sessions', ['id' => 'a']);
        $this->assertDatabaseMissing('sessions', ['id' => 'b']);
        $this->assertDatabaseHas('sessions', ['id' => 'theirs']);
    }

    public function test_user_can_save_settings(): void
    {
        $user = User::factory()->create();
        $settings = ['font_family' => 'segoe-ui', 'text_case' => 'uppercase', 'font_size' => 'lg'];

        $this->actingAs($user)
            ->putJson('/api/account/settings', $settings)
            ->assertOk()
            ->assertJsonPath('settings.font_size', 'lg');

        $this->assertSame($settings, $user->fresh()->settings);
    }

    public function test_user_can_save_theme(): void
    {
        $user = User::factory()->create();
        $base = ['font_family' => 'default', 'text_case' => 'normal', 'font_size' => 'md'];

        $this->actingAs($user)
            ->putJson('/api/account/settings', [...$base, 'theme' => 'pale'])
            ->assertOk()
            ->assertJsonPath('settings.theme', 'pale');

        $this->actingAs($user)
            ->putJson('/api/account/settings', [...$base, 'theme' => 'neon'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('theme');
    }

    public function test_user_can_save_reduced_effects(): void
    {
        $user = User::factory()->create();
        $base = ['font_family' => 'default', 'text_case' => 'normal', 'font_size' => 'md'];

        $this->actingAs($user)
            ->putJson('/api/account/settings', [...$base, 'reduced_effects' => true])
            ->assertOk()
            ->assertJsonPath('settings.reduced_effects', true);

        $this->actingAs($user)
            ->putJson('/api/account/settings', [...$base, 'reduced_effects' => 'talvez'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reduced_effects');
    }

    public function test_user_can_save_visible_columns_per_resource(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson('/api/account/columns', ['resource' => 'users', 'columns' => ['id', 'name']])
            ->assertOk();

        $this->assertSame(['id', 'name'], $user->fresh()->settings['columns']['users']);
    }

    public function test_saving_display_settings_keeps_visible_columns(): void
    {
        $user = User::factory()->create(['settings' => ['columns' => ['users' => ['id']]]]);

        $this->actingAs($user)
            ->putJson('/api/account/settings', ['font_family' => 'default', 'text_case' => 'normal', 'font_size' => 'md'])
            ->assertOk();

        $this->assertSame(['id'], $user->fresh()->settings['columns']['users']);
    }

    public function test_settings_reject_unknown_values(): void
    {
        $this->actingAs(User::factory()->create())
            ->putJson('/api/account/settings', ['font_family' => 'comic', 'text_case' => 'normal', 'font_size' => 'md'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('font_family');
    }

    public function test_user_can_delete_own_account_with_password(): void
    {
        $user = User::factory()->create();
        $this->insertSession('mine', $user->id);

        $this->actingAs($user)
            ->deleteJson('/api/account', ['current_password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');
        $this->assertModelExists($user);

        $this->actingAs($user)
            ->deleteJson('/api/account', ['current_password' => 'password'])
            ->assertNoContent();

        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('sessions', ['id' => 'mine']);
    }

    public function test_only_admin_cannot_delete_own_account(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->deleteJson('/api/account', ['current_password' => 'password'])
            ->assertUnprocessable();
        $this->assertModelExists($admin);

        User::factory()->create(['is_admin' => true]);
        $this->actingAs($admin)
            ->deleteJson('/api/account', ['current_password' => 'password'])
            ->assertNoContent();
    }

    private function insertSession(string $id, int $userId): void
    {
        DB::table('sessions')->insert([
            'id' => $id,
            'user_id' => $userId,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 Chrome/120 Windows',
            'payload' => '',
            'last_activity' => time(),
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_guest_is_unauthorized(): void
    {
        $this->getJson('/api/users')->assertUnauthorized();
    }

    public function test_non_admin_is_forbidden_everywhere(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->getJson('/api/users')->assertForbidden();
        $this->actingAs($user)->postJson('/api/users', [])->assertForbidden();
        $this->actingAs($user)->putJson("/api/users/{$other->id}", [])->assertForbidden();
        $this->actingAs($user)->deleteJson("/api/users/{$other->id}")->assertForbidden();
        $this->assertModelExists($other);
    }

    public function test_admin_can_list_search_and_sort_users(): void
    {
        User::factory()->create(['name' => 'Zeca Silva', 'email' => 'zeca@example.com']);
        User::factory()->create(['name' => 'Ana Souza', 'email' => 'ana@example.com']);

        $this->actingAs($this->admin())
            ->getJson('/api/users?search=zeca')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('overall', User::count())
            ->assertJsonPath('data.0.email', 'zeca@example.com')
            ->assertJsonMissingPath('data.0.password');

        $this->actingAs($this->admin())
            ->getJson('/api/users?sort_by=name&descending=1&search=@example.com')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Zeca Silva');
    }

    public function test_search_covers_id_name_and_email_only(): void
    {
        $user = User::factory()->create([
            'name' => 'Zeca Silva',
            'email' => 'zeca@example.com',
            'created_at' => '2031-07-09 10:00:00',
            'remember_token' => 'secrettoken',
        ]);
        $admin = User::factory()->create(['is_admin' => true, 'email' => 'admin@example.com']);

        $this->actingAs($admin)
            ->getJson("/api/users?search={$user->id}")
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $user->id);

        foreach (['2031-07-09', 'secrettoken'] as $term) {
            $this->actingAs($admin)
                ->getJson("/api/users?search={$term}")
                ->assertOk()
                ->assertJsonPath('total', 0);
        }
    }

    public function test_search_wildcard_and_literal_percent(): void
    {
        User::factory()->create(['name' => 'Jhon Wick', 'email' => 'a@example.com']);
        User::factory()->create(['name' => 'Big Jhon Wick', 'email' => 'b@example.com']);
        User::factory()->create(['name' => '100% Real', 'email' => 'c@example.com']);
        User::factory()->create(['name' => '100 Real', 'email' => 'd@example.com']);
        $admin = $this->actingAs($this->admin());

        $admin->getJson('/api/users?search='.urlencode('Jhon  Wick'))->assertJsonPath('total', 2);
        $admin->getJson('/api/users?search='.urlencode('Jhon??'))->assertJsonPath('total', 1);
        $admin->getJson('/api/users?search='.urlencode('??Jhon Wick'))->assertJsonPath('total', 2);
        $admin->getJson('/api/users?search='.urlencode('100%'))->assertJsonPath('total', 1);
        $admin->getJson('/api/users?search='.urlencode('1_0'))->assertJsonPath('total', 0);
    }

    public function test_list_rejects_invalid_sort_column(): void
    {
        $this->actingAs($this->admin())
            ->getJson('/api/users?sort_by=password')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sort_by');
    }

    public function test_admin_can_create_user(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/api/users', [
                'name' => 'Novo',
                'email' => 'novo@example.com',
                'password' => 'secret-pass-123',
                'is_admin' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('is_admin', true);

        $created = User::where('email', 'novo@example.com')->firstOrFail();
        $this->assertTrue(Hash::check('secret-pass-123', $created->password));
    }

    public function test_create_requires_password_and_unique_email(): void
    {
        $existing = User::factory()->create();

        $this->actingAs($this->admin())
            ->postJson('/api/users', ['name' => 'X', 'email' => $existing->email])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_admin_can_update_user_and_password_is_optional(): void
    {
        $user = User::factory()->create();
        $hash = $user->password;

        $this->actingAs($this->admin())
            ->putJson("/api/users/{$user->id}", ['name' => 'Renomeado', 'email' => $user->email, 'is_admin' => true])
            ->assertOk();

        $user->refresh();
        $this->assertSame('Renomeado', $user->name);
        $this->assertTrue($user->is_admin);
        $this->assertSame($hash, $user->password);

        $this->actingAs($this->admin())
            ->putJson("/api/users/{$user->id}", ['name' => 'Renomeado', 'email' => $user->email, 'password' => 'another-pass-123'])
            ->assertOk();

        $this->assertTrue(Hash::check('another-pass-123', $user->fresh()->password));
    }

    public function test_admin_cannot_remove_own_admin_flag(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->putJson("/api/users/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'is_admin' => false])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_admin');

        $this->assertTrue($admin->fresh()->is_admin);
    }

    public function test_admin_can_delete_user_and_their_sessions(): void
    {
        $user = User::factory()->create();
        DB::table('sessions')->insert([
            'id' => 'victim', 'user_id' => $user->id, 'payload' => '', 'last_activity' => time(),
        ]);

        $this->actingAs($this->admin())->deleteJson("/api/users/{$user->id}")->assertNoContent();

        $this->assertModelMissing($user);
        $this->assertDatabaseMissing('sessions', ['id' => 'victim']);
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->deleteJson("/api/users/{$admin->id}")
            ->assertUnprocessable();

        $this->assertModelExists($admin);
    }
}

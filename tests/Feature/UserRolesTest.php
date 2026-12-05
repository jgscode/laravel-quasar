<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithRbac;
use Tests\TestCase;

class UserRolesTest extends TestCase
{
    use InteractsWithRbac;
    use RefreshDatabase;

    private const USERS = ['users.index', 'users.store', 'users.update', 'users.destroy'];

    private function payload(array $extra = []): array
    {
        return ['name' => 'Fulano', 'email' => 'fulano@example.com', 'password' => 'longenough123', ...$extra];
    }

    /** A manager: may manage users and holds the "Gestor" role, nothing else. */
    private function manager(): array
    {
        $this->syncPermissions();
        $role = $this->roleWith('Gestor', self::USERS);

        return [$this->userWith($role), $role];
    }

    public function test_a_role_with_user_permissions_can_manage_users(): void
    {
        [$manager] = $this->manager();
        $target = User::factory()->create();

        $this->actingAs($manager)->getJson('/api/users')->assertOk();
        $this->actingAs($manager)->postJson('/api/users', $this->payload())->assertCreated();
        $this->actingAs($manager)->putJson("/api/users/{$target->id}", $this->payload(['email' => $target->email]))->assertOk();
        $this->actingAs($manager)->deleteJson("/api/users/{$target->id}")->assertNoContent();
    }

    public function test_user_permissions_are_checked_one_by_one(): void
    {
        $this->syncPermissions();
        $reader = $this->userWith($this->roleWith('Leitor', ['users.index']));
        $target = User::factory()->create();

        $this->actingAs($reader)->getJson('/api/users')->assertOk();
        $this->actingAs($reader)->postJson('/api/users', $this->payload())->assertForbidden();
        $this->actingAs($reader)->putJson("/api/users/{$target->id}", $this->payload())->assertForbidden();
        $this->actingAs($reader)->deleteJson("/api/users/{$target->id}")->assertForbidden();
    }

    public function test_the_user_list_shows_each_users_roles(): void
    {
        $this->syncPermissions();
        $role = $this->roleWith('Vendedor');
        $this->userWith($role);

        $this->actingAs($this->admin())->getJson('/api/users?sort_by=id&limit=1')
            ->assertOk()
            ->assertJsonPath('data.0.roles.0.name', 'Vendedor')
            ->assertJsonMissingPath('data.0.roles.0.pivot');
    }

    // ---- Which roles can be handed out ----

    public function test_admin_may_assign_any_role_and_replaces_the_set(): void
    {
        $this->syncPermissions();
        $a = $this->roleWith('A');
        $b = $this->roleWith('B');
        $target = $this->userWith($a);

        $this->actingAs($this->admin())->putJson("/api/users/{$target->id}", $this->payload([
            'email' => $target->email, 'role_ids' => [$b->id],
        ]))->assertOk()->assertJsonPath('roles.0.name', 'B');

        $this->assertSame([$b->id], $target->roles()->pluck('roles.id')->all());
    }

    public function test_assignable_roles_are_all_for_admins_and_own_for_others(): void
    {
        [$manager, $gestor] = $this->manager();
        $this->roleWith('Outro');

        $this->actingAs($this->admin())->getJson('/api/users/roles')->assertOk()->assertJsonCount(2);
        $this->actingAs($manager)->getJson('/api/users/roles')->assertOk()
            ->assertJsonCount(1)->assertJsonPath('0.name', 'Gestor');

        $this->actingAs($this->userWith($this->roleWith('Leitor', ['users.index'])))
            ->getJson('/api/users/roles')->assertForbidden();
    }

    public function test_non_admin_can_assign_only_roles_they_hold(): void
    {
        [$manager, $gestor] = $this->manager();
        $other = $this->roleWith('Outro');
        $target = User::factory()->create();

        $this->actingAs($manager)->putJson("/api/users/{$target->id}", $this->payload([
            'email' => $target->email, 'role_ids' => [$other->id],
        ]))->assertUnprocessable()->assertJsonValidationErrors('role_ids');

        $this->actingAs($manager)->putJson("/api/users/{$target->id}", $this->payload([
            'email' => $target->email, 'role_ids' => [$gestor->id],
        ]))->assertOk();

        $this->assertSame([$gestor->id], $target->roles()->pluck('roles.id')->all());
    }

    public function test_a_refused_assignment_changes_nothing_else(): void
    {
        [$manager] = $this->manager();
        $other = $this->roleWith('Outro');
        $target = User::factory()->create(['name' => 'Antes']);

        $this->actingAs($manager)->putJson("/api/users/{$target->id}", $this->payload([
            'name' => 'Depois', 'email' => $target->email, 'role_ids' => [$other->id],
        ]))->assertUnprocessable();

        $this->assertSame('Antes', $target->fresh()->name);
    }

    public function test_non_admin_leaves_the_targets_other_roles_untouched(): void
    {
        [$manager, $gestor] = $this->manager();
        // A role the manager does not hold, yet whose permissions are within the manager's own.
        $locked = $this->roleWith('Bloqueado', ['users.index']);
        $target = $this->userWith($locked, $gestor);

        // Asking for "no roles" only removes what the manager is allowed to manage.
        $this->actingAs($manager)->putJson("/api/users/{$target->id}", $this->payload([
            'email' => $target->email, 'role_ids' => [],
        ]))->assertOk();

        $this->assertSame([$locked->id], $target->roles()->pluck('roles.id')->all());
    }

    public function test_non_admin_can_create_a_user_with_a_role_they_hold(): void
    {
        [$manager, $gestor] = $this->manager();

        $this->actingAs($manager)->postJson('/api/users', $this->payload(['role_ids' => [$gestor->id]]))
            ->assertCreated()->assertJsonPath('roles.0.name', 'Gestor');

        $other = $this->roleWith('Outro');
        $this->actingAs($manager)->postJson('/api/users', $this->payload(['email' => 'b@example.com', 'role_ids' => [$other->id]]))
            ->assertUnprocessable()->assertJsonValidationErrors('role_ids');
        $this->assertDatabaseMissing('users', ['email' => 'b@example.com']);
    }

    public function test_role_ids_must_exist(): void
    {
        $this->actingAs($this->admin())->postJson('/api/users', $this->payload(['role_ids' => [9999]]))
            ->assertUnprocessable()->assertJsonValidationErrors('role_ids.0');
    }

    // ---- Admin flag and more privileged users ----

    public function test_only_admins_can_make_admins(): void
    {
        [$manager] = $this->manager();
        $target = User::factory()->create();

        $this->actingAs($manager)->postJson('/api/users', $this->payload(['is_admin' => true]))
            ->assertUnprocessable()->assertJsonValidationErrors('is_admin');
        $this->actingAs($manager)->putJson("/api/users/{$target->id}", $this->payload(['email' => $target->email, 'is_admin' => true]))
            ->assertUnprocessable()->assertJsonValidationErrors('is_admin');
        $this->assertFalse($target->fresh()->is_admin);

        // Re-sending the current value (what a form does) is fine.
        $this->actingAs($manager)->putJson("/api/users/{$target->id}", $this->payload(['email' => $target->email, 'is_admin' => false]))
            ->assertOk();
    }

    public function test_non_admin_cannot_touch_admins(): void
    {
        [$manager] = $this->manager();
        $admin = $this->admin();

        $this->actingAs($manager)->putJson("/api/users/{$admin->id}", $this->payload(['email' => 'novo@example.com']))->assertForbidden();
        $this->actingAs($manager)->deleteJson("/api/users/{$admin->id}")->assertForbidden();
        $this->assertSame($admin->email, $admin->fresh()->email);
        $this->assertModelExists($admin);
    }

    public function test_non_admin_cannot_touch_users_with_permissions_they_lack(): void
    {
        [$manager] = $this->manager();
        $stronger = $this->userWith($this->roleWith('Dono', [...self::USERS, 'guineapigs.destroy']));
        $weaker = $this->userWith($this->roleWith('Leitor', ['users.index']));

        $this->actingAs($manager)->putJson("/api/users/{$stronger->id}", $this->payload(['email' => 'x@example.com']))->assertForbidden();
        $this->actingAs($manager)->deleteJson("/api/users/{$stronger->id}")->assertForbidden();
        $this->assertModelExists($stronger);

        $this->actingAs($manager)->putJson("/api/users/{$weaker->id}", $this->payload(['email' => $weaker->email]))->assertOk();
        $this->actingAs($manager)->deleteJson("/api/users/{$weaker->id}")->assertNoContent();
    }

    public function test_admin_still_manages_everyone(): void
    {
        $this->syncPermissions();
        $admin = $this->admin();
        $other = $this->admin();
        $strong = $this->userWith($this->roleWith('Dono', self::USERS));

        $this->actingAs($admin)->putJson("/api/users/{$other->id}", $this->payload(['email' => $other->email]))->assertOk();
        $this->actingAs($admin)->deleteJson("/api/users/{$strong->id}")->assertNoContent();
    }

    public function test_deleting_a_user_drops_their_role_links(): void
    {
        $this->syncPermissions();
        $role = $this->roleWith('Vendedor');
        $target = $this->userWith($role);

        $this->actingAs($this->admin())->deleteJson("/api/users/{$target->id}")->assertNoContent();

        $this->assertDatabaseMissing('role_user', ['user_id' => $target->id]);
        $this->assertModelExists($role);
    }
}

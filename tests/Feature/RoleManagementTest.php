<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithRbac;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use InteractsWithRbac;
    use RefreshDatabase;

    private function permissionIds(string ...$names): array
    {
        return Permission::whereIn('name', $names)->pluck('id')->all();
    }

    public function test_only_admins_reach_the_roles_endpoints_even_with_every_permission(): void
    {
        $this->syncPermissions();
        $role = $this->roleWith('Tudo', Permission::pluck('name')->all());
        $user = $this->userWith($role);

        $this->getJson('/api/roles')->assertUnauthorized();
        $this->actingAs($user)->getJson('/api/roles')->assertForbidden();
        $this->actingAs($user)->postJson('/api/roles', ['name' => 'X'])->assertForbidden();
        $this->actingAs($user)->putJson("/api/roles/{$role->id}", ['name' => 'X'])->assertForbidden();
        $this->actingAs($user)->deleteJson("/api/roles/{$role->id}")->assertForbidden();
        $this->assertSame('Tudo', $role->fresh()->name);
    }

    public function test_admin_creates_a_role_with_permissions(): void
    {
        $this->syncPermissions();

        $response = $this->actingAs($this->admin())->postJson('/api/roles', [
            'name' => 'Vendedor',
            'description' => 'Atende o balcão',
            'permission_ids' => $this->permissionIds('guineapigs.index', 'guineapigs.show'),
        ])->assertCreated();

        $response->assertJsonPath('name', 'Vendedor')
            ->assertJsonPath('description', 'Atende o balcão')
            ->assertJsonPath('users_count', 0)
            ->assertJsonCount(2, 'permission_ids');
        $this->assertSame(
            ['guineapigs.index', 'guineapigs.show'],
            Role::first()->permissions()->orderBy('name')->pluck('name')->all(),
        );
    }

    public function test_role_names_are_unique_and_validated(): void
    {
        $this->syncPermissions();
        $admin = $this->admin();
        Role::create(['name' => 'Vendedor']);

        $this->actingAs($admin)->postJson('/api/roles', ['name' => 'Vendedor'])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->actingAs($admin)->postJson('/api/roles', ['name' => ''])
            ->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->actingAs($admin)->postJson('/api/roles', ['name' => 'Novo', 'permission_ids' => [9999]])
            ->assertUnprocessable()->assertJsonValidationErrors('permission_ids.0');
    }

    public function test_admin_edits_a_role_and_its_permissions(): void
    {
        $this->syncPermissions();
        $role = $this->roleWith('Vendedor', ['guineapigs.index']);

        $this->actingAs($this->admin())->putJson("/api/roles/{$role->id}", [
            'name' => 'Vendedor Sênior',
            'description' => null,
            'permission_ids' => $this->permissionIds('guineapigs.store', 'guineapigs.update'),
        ])->assertOk()->assertJsonPath('name', 'Vendedor Sênior')->assertJsonCount(2, 'permission_ids');

        $this->assertSame(
            ['guineapigs.store', 'guineapigs.update'],
            $role->fresh()->permissions()->orderBy('name')->pluck('name')->all(),
        );
    }

    public function test_updating_without_permission_ids_keeps_them(): void
    {
        $this->syncPermissions();
        $role = $this->roleWith('Vendedor', ['guineapigs.index']);

        $this->actingAs($this->admin())->putJson("/api/roles/{$role->id}", ['name' => 'Outro'])->assertOk();

        $this->assertSame(['guineapigs.index'], $role->fresh()->permissions()->pluck('name')->all());
    }

    public function test_a_role_can_be_renamed_to_itself(): void
    {
        $role = Role::create(['name' => 'Vendedor']);

        $this->actingAs($this->admin())->putJson("/api/roles/{$role->id}", ['name' => 'Vendedor'])->assertOk();
    }

    public function test_changing_a_role_changes_what_its_users_can_do_at_once(): void
    {
        $this->syncPermissions();
        $role = $this->roleWith('Vendedor', ['guineapigs.index']);
        $user = $this->userWith($role);
        $admin = $this->admin();

        $this->actingAs($user)->getJson('/api/guineapigs')->assertOk();

        $this->actingAs($admin)->putJson("/api/roles/{$role->id}", ['name' => 'Vendedor', 'permission_ids' => []])
            ->assertOk();

        // A fresh instance, as the next request would have (permissions are cached per instance).
        $this->actingAs($user->fresh())->getJson('/api/guineapigs')->assertForbidden();
    }

    public function test_listing_shows_user_and_permission_counts(): void
    {
        $this->syncPermissions();
        $role = $this->roleWith('Vendedor', ['guineapigs.index', 'guineapigs.show']);
        $this->userWith($role);
        $this->userWith($role);

        $this->actingAs($this->admin())->getJson('/api/roles')
            ->assertOk()
            ->assertJsonPath('0.name', 'Vendedor')
            ->assertJsonPath('0.users_count', 2)
            ->assertJsonCount(2, '0.permission_ids');
    }

    public function test_deleting_a_role_takes_it_away_from_its_users(): void
    {
        $this->syncPermissions();
        $role = $this->roleWith('Vendedor', ['guineapigs.index']);
        $user = $this->userWith($role);

        $this->actingAs($this->admin())->deleteJson("/api/roles/{$role->id}")->assertNoContent();

        $this->assertModelMissing($role);
        $this->assertModelExists($user);
        $this->assertSame(0, $user->roles()->count());
        $this->actingAs($user)->getJson('/api/guineapigs')->assertForbidden();
    }
}

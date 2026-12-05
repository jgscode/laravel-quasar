<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Guineapig;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithRbac;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use InteractsWithRbac;
    use RefreshDatabase;

    private const GUINEAPIG = ['name' => 'Caneta', 'description' => null];

    public function test_sync_creates_a_permission_per_protected_route_with_its_label(): void
    {
        $this->syncPermissions();

        $this->assertSame(
            ['guineapigs.destroy', 'guineapigs.index', 'guineapigs.show', 'guineapigs.store', 'guineapigs.update',
                'users.destroy', 'users.index', 'users.store', 'users.update'],
            Permission::orderBy('name')->pluck('name')->all(),
        );
        $this->assertSame('Listar usuários', Permission::where('name', 'users.index')->value('label'));
    }

    public function test_sync_ignores_routes_that_are_not_marked_for_rbac(): void
    {
        $this->syncPermissions();

        // Auth, own-account, roles editor, permission list and the test-only user/roles helper.
        $names = Permission::pluck('name');
        foreach (['roles.index', 'roles.store', 'filters.index'] as $name) {
            $this->assertTrue(Route::has($name), "$name should exist as a route");
            $this->assertNotContains($name, $names);
        }
        $this->assertCount(9, $names);
    }

    public function test_sync_is_idempotent_and_refreshes_labels(): void
    {
        $this->syncPermissions();
        Permission::where('name', 'users.index')->update(['label' => 'Velho']);

        $this->syncPermissions();

        $this->assertSame(9, Permission::count());
        $this->assertSame('Listar usuários', Permission::where('name', 'users.index')->value('label'));
    }

    public function test_sync_removes_permissions_of_routes_that_no_longer_exist(): void
    {
        $this->syncPermissions();
        $gone = Permission::create(['name' => 'old.index', 'label' => 'Rota antiga']);
        $role = $this->roleWith('Antigo', ['users.index']);
        $role->permissions()->attach($gone);

        $this->syncPermissions();

        $this->assertModelMissing($gone);
        $this->assertSame(['users.index'], $role->permissions()->pluck('name')->all());
    }

    public function test_guest_is_unauthorized(): void
    {
        $this->getJson('/api/guineapigs')->assertUnauthorized();
    }

    public function test_user_without_a_role_is_forbidden(): void
    {
        $this->syncPermissions();

        $this->actingAs($this->userWith())->getJson('/api/guineapigs')->assertForbidden();
    }

    public function test_a_role_grants_exactly_its_permissions(): void
    {
        $this->syncPermissions();
        $user = $this->userWith($this->roleWith('Leitor', ['guineapigs.index', 'guineapigs.show']));
        $guineapig = Guineapig::factory()->create();

        $this->actingAs($user)->getJson('/api/guineapigs')->assertOk();
        $this->actingAs($user)->getJson("/api/guineapigs/{$guineapig->id}")->assertOk();
        $this->actingAs($user)->postJson('/api/guineapigs', self::GUINEAPIG)->assertForbidden();
        $this->actingAs($user)->putJson("/api/guineapigs/{$guineapig->id}", self::GUINEAPIG)->assertForbidden();
        $this->actingAs($user)->deleteJson("/api/guineapigs/{$guineapig->id}")->assertForbidden();
    }

    public function test_permissions_of_all_roles_add_up(): void
    {
        $this->syncPermissions();
        $user = $this->userWith(
            $this->roleWith('Leitor', ['guineapigs.index']),
            $this->roleWith('Criador', ['guineapigs.store']),
        );

        $this->actingAs($user)->getJson('/api/guineapigs')->assertOk();
        $this->actingAs($user)->postJson('/api/guineapigs', self::GUINEAPIG)->assertCreated();
    }

    public function test_admin_ignores_rbac(): void
    {
        // No permission was even synced: admins do not need one.
        $admin = $this->admin();

        $this->actingAs($admin)->postJson('/api/guineapigs', self::GUINEAPIG)->assertCreated();
        $this->actingAs($admin)->getJson('/api/guineapigs')->assertOk()->assertJsonCount(1);
    }

    public function test_guineapig_crud_works_for_a_role_with_every_guineapig_permission(): void
    {
        $this->syncPermissions();
        $user = $this->userWith($this->roleWith('Estoque', [
            'guineapigs.index', 'guineapigs.show', 'guineapigs.store', 'guineapigs.update', 'guineapigs.destroy',
        ]));

        $id = $this->actingAs($user)->postJson('/api/guineapigs', self::GUINEAPIG)->assertCreated()->json('id');
        $this->actingAs($user)->putJson("/api/guineapigs/$id", [...self::GUINEAPIG, 'name' => 'Lápis'])
            ->assertOk()->assertJsonPath('name', 'Lápis');
        $this->actingAs($user)->deleteJson("/api/guineapigs/$id")->assertNoContent();
        $this->assertDatabaseMissing('guineapigs', ['id' => $id]);
    }

    public function test_the_sandbox_routes_exist_in_the_testing_environment(): void
    {
        $this->assertContains($this->app->environment(), ['local', 'testing']);
        $this->assertTrue(Route::has('guineapigs.index'));
    }

    public function test_permission_list_is_admin_only_and_read_only(): void
    {
        $this->syncPermissions();
        $admin = $this->admin();

        $this->actingAs($this->userWith($this->roleWith('Tudo', Permission::pluck('name')->all())))
            ->getJson('/api/permissions')->assertForbidden();

        $list = $this->actingAs($admin)->getJson('/api/permissions')->assertOk();
        $list->assertJsonCount(9)
            ->assertJsonPath('0.group_label', 'Cobaias')
            ->assertJsonPath('0.name', 'guineapigs.index')
            ->assertJsonPath('0.label', 'Listar cobaias')
            ->assertJsonStructure([['id', 'name', 'label', 'group', 'group_label']]);

        $id = Permission::first()->id;
        $this->actingAs($admin)->postJson('/api/permissions', ['name' => 'x', 'label' => 'x'])->assertStatus(405);
        $this->actingAs($admin)->putJson("/api/permissions/$id", ["label" => "x"])->assertNotFound();
        $this->actingAs($admin)->deleteJson("/api/permissions/$id")->assertNotFound();
    }

    public function test_login_and_current_user_carry_the_permissions(): void
    {
        $this->syncPermissions();
        $user = $this->userWith($this->roleWith('Leitor', ['guineapigs.index', 'users.index']));

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('permissions', ['guineapigs.index', 'users.index']);

        $this->getJson('/api/user')->assertOk()->assertJsonPath('permissions', ['guineapigs.index', 'users.index']);
    }
}

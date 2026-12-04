<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithRbac;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use InteractsWithRbac;
    use RefreshDatabase;

    private const PRODUCT = ['name' => 'Caneta', 'description' => null, 'price' => 3.5, 'stock' => 10];

    public function test_sync_creates_a_permission_per_protected_route_with_its_label(): void
    {
        $this->syncPermissions();

        $this->assertSame(
            ['products.destroy', 'products.index', 'products.show', 'products.store', 'products.update',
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
        $this->getJson('/api/products')->assertUnauthorized();
    }

    public function test_user_without_a_role_is_forbidden(): void
    {
        $this->syncPermissions();

        $this->actingAs($this->userWith())->getJson('/api/products')->assertForbidden();
    }

    public function test_a_role_grants_exactly_its_permissions(): void
    {
        $this->syncPermissions();
        $user = $this->userWith($this->roleWith('Leitor', ['products.index', 'products.show']));
        $product = Product::factory()->create();

        $this->actingAs($user)->getJson('/api/products')->assertOk();
        $this->actingAs($user)->getJson("/api/products/{$product->id}")->assertOk();
        $this->actingAs($user)->postJson('/api/products', self::PRODUCT)->assertForbidden();
        $this->actingAs($user)->putJson("/api/products/{$product->id}", self::PRODUCT)->assertForbidden();
        $this->actingAs($user)->deleteJson("/api/products/{$product->id}")->assertForbidden();
    }

    public function test_permissions_of_all_roles_add_up(): void
    {
        $this->syncPermissions();
        $user = $this->userWith(
            $this->roleWith('Leitor', ['products.index']),
            $this->roleWith('Criador', ['products.store']),
        );

        $this->actingAs($user)->getJson('/api/products')->assertOk();
        $this->actingAs($user)->postJson('/api/products', self::PRODUCT)->assertCreated();
    }

    public function test_admin_ignores_rbac(): void
    {
        // No permission was even synced: admins do not need one.
        $admin = $this->admin();

        $this->actingAs($admin)->postJson('/api/products', self::PRODUCT)->assertCreated();
        $this->actingAs($admin)->getJson('/api/products')->assertOk()->assertJsonCount(1);
    }

    public function test_product_crud_works_for_a_role_with_every_product_permission(): void
    {
        $this->syncPermissions();
        $user = $this->userWith($this->roleWith('Estoque', [
            'products.index', 'products.show', 'products.store', 'products.update', 'products.destroy',
        ]));

        $id = $this->actingAs($user)->postJson('/api/products', self::PRODUCT)->assertCreated()->json('id');
        $this->actingAs($user)->putJson("/api/products/$id", [...self::PRODUCT, 'name' => 'Lápis'])
            ->assertOk()->assertJsonPath('name', 'Lápis');
        $this->actingAs($user)->deleteJson("/api/products/$id")->assertNoContent();
        $this->assertDatabaseMissing('products', ['id' => $id]);
    }

    public function test_the_sandbox_routes_exist_in_the_testing_environment(): void
    {
        $this->assertContains($this->app->environment(), ['local', 'testing']);
        $this->assertTrue(Route::has('products.index'));
    }

    public function test_permission_list_is_admin_only_and_read_only(): void
    {
        $this->syncPermissions();
        $admin = $this->admin();

        $this->actingAs($this->userWith($this->roleWith('Tudo', Permission::pluck('name')->all())))
            ->getJson('/api/permissions')->assertForbidden();

        $list = $this->actingAs($admin)->getJson('/api/permissions')->assertOk();
        $list->assertJsonCount(9)
            ->assertJsonPath('0.group_label', 'Produtos (cobaia)')
            ->assertJsonPath('0.name', 'products.index')
            ->assertJsonPath('0.label', 'Listar produtos')
            ->assertJsonStructure([['id', 'name', 'label', 'group', 'group_label']]);

        $id = Permission::first()->id;
        $this->actingAs($admin)->postJson('/api/permissions', ['name' => 'x', 'label' => 'x'])->assertStatus(405);
        $this->actingAs($admin)->putJson("/api/permissions/$id", ["label" => "x"])->assertNotFound();
        $this->actingAs($admin)->deleteJson("/api/permissions/$id")->assertNotFound();
    }

    public function test_login_and_current_user_carry_the_permissions(): void
    {
        $this->syncPermissions();
        $user = $this->userWith($this->roleWith('Leitor', ['products.index', 'users.index']));

        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('permissions', ['products.index', 'users.index']);

        $this->getJson('/api/user')->assertOk()->assertJsonPath('permissions', ['products.index', 'users.index']);
    }
}

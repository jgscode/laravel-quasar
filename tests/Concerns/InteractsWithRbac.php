<?php

namespace Tests\Concerns;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;

trait InteractsWithRbac
{
    /** Fills `permissions` from the routes, like a deploy would. */
    protected function syncPermissions(): void
    {
        Artisan::call('permissions:sync');
    }

    /** @param  array<int, string>  $permissionNames */
    protected function roleWith(string $name, array $permissionNames = []): Role
    {
        $role = Role::create(['name' => $name]);
        $role->permissions()->sync(Permission::whereIn('name', $permissionNames)->pluck('id')->all());

        return $role;
    }

    protected function userWith(Role ...$roles): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(array_map(fn (Role $role) => $role->id, $roles));

        return $user;
    }

    protected function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }
}

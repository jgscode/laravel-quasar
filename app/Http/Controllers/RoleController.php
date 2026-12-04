<?php

namespace App\Http\Controllers;

use App\Http\Requests\RoleRequest;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/** Roles editor (admin only): a role is a name plus the permissions ticked for it. */
class RoleController extends Controller
{
    public function index(): JsonResponse
    {
        $roles = Role::query()->withCount('users')->with('permissions:id')->orderBy('name')->get();

        return response()->json($roles->map(fn (Role $role) => $this->present($role)));
    }

    public function store(RoleRequest $request): JsonResponse
    {
        $role = DB::transaction(function () use ($request) {
            $role = Role::create($request->safe()->only(['name', 'description']));
            $role->permissions()->sync($request->input('permission_ids', []));

            return $role;
        });

        return response()->json($this->present($this->fresh($role)), 201);
    }

    public function update(RoleRequest $request, Role $role): JsonResponse
    {
        DB::transaction(function () use ($request, $role) {
            $role->update($request->safe()->only(['name', 'description']));

            if ($request->has('permission_ids')) {
                $role->permissions()->sync($request->input('permission_ids'));
            }
        });

        return response()->json($this->present($this->fresh($role)));
    }

    /** Users who had the role simply lose it (and what it gave them). */
    public function destroy(Role $role): JsonResponse
    {
        $role->delete();

        return response()->json(status: 204);
    }

    private function fresh(Role $role): Role
    {
        return $role->loadCount('users')->load('permissions:id');
    }

    /** @return array<string, mixed> */
    private function present(Role $role): array
    {
        return [
            'id' => $role->id,
            'name' => $role->name,
            'description' => $role->description,
            'users_count' => $role->users_count,
            'permission_ids' => $role->permissions->pluck('id')->all(),
        ];
    }
}

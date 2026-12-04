<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;

/**
 * Read-only list of permissions. They come from the routes (`php artisan permissions:sync`),
 * so there is deliberately no way to create, edit or delete one here.
 */
class PermissionController extends Controller
{
    /** Usual order of the actions inside a group. */
    private const ACTION_ORDER = ['index' => 0, 'show' => 1, 'store' => 2, 'update' => 3, 'destroy' => 4];

    public function index(): JsonResponse
    {
        $locale = config('rbac.locale');

        $permissions = Permission::query()->orderBy('name')->get()->map(function (Permission $permission) use ($locale) {
            $group = Str::beforeLast($permission->name, '.');
            $groupLabel = trans("permissions.$group._group", [], $locale);

            return [
                'id' => $permission->id,
                'name' => $permission->name,
                'label' => $permission->label,
                'group' => $group,
                'group_label' => is_string($groupLabel) ? $groupLabel : Str::headline($group),
            ];
        });

        return response()->json(
            $permissions
                ->sortBy([
                    fn ($a, $b) => strcmp($a['group_label'], $b['group_label']),
                    fn ($a, $b) => (self::ACTION_ORDER[Str::afterLast($a['name'], '.')] ?? 99)
                        <=> (self::ACTION_ORDER[Str::afterLast($b['name'], '.')] ?? 99),
                    fn ($a, $b) => strcmp($a['name'], $b['name']),
                ])
                ->values(),
        );
    }
}

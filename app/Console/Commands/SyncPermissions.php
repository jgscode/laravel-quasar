<?php

namespace App\Console\Commands;

use App\Models\Permission;
use Illuminate\Console\Command;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Keeps the `permissions` table equal to the named routes marked with the RBAC middleware:
 * new routes are added, labels refreshed, and permissions of removed routes deleted
 * (which also takes them away from every role).
 */
class SyncPermissions extends Command
{
    protected $signature = 'permissions:sync';

    protected $description = 'Sync the permissions table with the RBAC-protected routes';

    public function handle(): int
    {
        $locale = config('rbac.locale');
        $labels = [];

        foreach ($this->protectedRoutes() as $name) {
            $key = "permissions.$name";
            $label = trans($key, [], $locale);

            if ($label === $key || ! is_string($label)) {
                $this->warn("No label for [$name]: add it to lang/$locale/permissions.php.");
                $label = Str::headline(str_replace('.', ' ', $name));
            }

            $labels[$name] = $label;
        }

        $created = $updated = 0;

        foreach ($labels as $name => $label) {
            $permission = Permission::updateOrCreate(['name' => $name], ['label' => $label]);
            $created += (int) $permission->wasRecentlyCreated;
            $updated += (int) (! $permission->wasRecentlyCreated && $permission->wasChanged());
        }

        $removed = Permission::whereNotIn('name', array_keys($labels))->get()->each->delete()->count();

        $this->info(sprintf(
            '%d permissions: %d created, %d updated, %d removed.',
            count($labels),
            $created,
            $updated,
            $removed,
        ));

        return self::SUCCESS;
    }

    /** @return array<int, string> Sorted names of the named routes behind the RBAC middleware. */
    private function protectedRoutes(): array
    {
        $alias = config('rbac.middleware');

        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (LaravelRoute $route) => $route->getName() && in_array($alias, $route->gatherMiddleware(), true))
            ->map(fn (LaravelRoute $route) => $route->getName())
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}

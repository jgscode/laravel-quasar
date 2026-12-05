<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Admin-only areas that RBAC never delegates (roles, role assignment rules).
        Gate::define('admin', fn (User $user) => $user->is_admin);

        // The RBAC test subject (guineapigs) exists only where it is safe to have it.
        if ($this->app->environment(['local', 'testing'])) {
            $this->loadMigrationsFrom(database_path('migrations/sandbox'));
        }
    }
}

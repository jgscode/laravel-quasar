<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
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

        // The reset link opens the SPA page; the e-mail is in Portuguese like the rest of the app.
        // Built from APP_URL, never from the request: a forged Host header must not decide where the token goes.
        $resetUrl = fn (User $user, string $token) => rtrim(config('app.url'), '/').'/redefinir-senha/'.$token.'?'.http_build_query(['email' => $user->email]);
        ResetPassword::createUrlUsing($resetUrl);
        ResetPassword::toMailUsing(fn (User $user, string $token) => (new MailMessage)
            ->subject('Redefinição de senha')
            ->line('Recebemos um pedido para redefinir a senha da sua conta.')
            ->action('Redefinir senha', $resetUrl($user, $token))
            ->line('O link expira em '.config('auth.passwords.users.expire').' minutos.')
            ->line('Se você não fez esse pedido, ignore este e-mail.'));

        // The RBAC test subject (guineapigs) exists only where it is safe to have it.
        if ($this->app->environment(['local', 'testing'])) {
            $this->loadMigrationsFrom(database_path('migrations/sandbox'));
        }
    }
}

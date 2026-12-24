<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class UserSeeder extends Seeder
{
    private const TOTAL = 100;

    /**
     * Ensure the admin exists and top regular users up to 100 in total
     * (factory default password). Safe to re-run: it only adds what is missing.
     * Development only: everyone knows that password. Elsewhere, use `php artisan admin:create`.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('UserSeeder is for development only. Use `php artisan admin:create`.');
        }

        User::firstOrCreate(
            ['email' => 'admin@localhost'],
            User::factory()->raw(['name' => 'Administrador', 'email' => 'admin@localhost', 'is_admin' => true]),
        );

        $missing = self::TOTAL - User::count();

        if ($missing > 0) {
            User::factory($missing)->create();
        }
    }
}

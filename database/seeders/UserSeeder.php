<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    private const TOTAL = 100;

    /**
     * Ensure the admin exists and top regular users up to 100 in total
     * (factory default password). Safe to re-run: it only adds what is missing.
     */
    public function run(): void
    {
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

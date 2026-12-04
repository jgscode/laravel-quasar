<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed 1 admin and 49 regular users (factory default password).
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Administrador',
            'email' => 'admin@localhost',
            'is_admin' => true,
        ]);

        User::factory(49)->create();
    }
}

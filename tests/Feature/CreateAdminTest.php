<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_an_administrator_who_can_log_in(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Nome', 'Maria')
            ->expectsQuestion('E-mail', 'maria@example.com')
            ->expectsQuestion('Senha', 'segredo-forte')
            ->expectsQuestion('Confirme a senha', 'segredo-forte')
            ->assertSuccessful();

        $admin = User::sole();
        $this->assertSame('Maria', $admin->name);
        $this->assertTrue($admin->is_admin);
        $this->assertTrue(Hash::check('segredo-forte', $admin->password));
    }

    public function test_rejects_an_email_already_in_use(): void
    {
        $user = User::factory()->create();

        $this->artisan('admin:create')
            ->expectsQuestion('Nome', 'Maria')
            ->expectsQuestion('E-mail', $user->email)
            ->expectsOutputToContain('O valor informado em e-mail já está em uso.')
            ->assertFailed();

        $this->assertFalse($user->refresh()->is_admin);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_rejects_a_password_that_is_too_short(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Nome', 'Maria')
            ->expectsQuestion('E-mail', 'maria@example.com')
            ->expectsQuestion('Senha', 'curta')
            ->assertFailed();

        $this->assertDatabaseEmpty('users');
    }

    public function test_creates_nobody_when_the_password_confirmation_differs(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Nome', 'Maria')
            ->expectsQuestion('E-mail', 'maria@example.com')
            ->expectsQuestion('Senha', 'segredo-forte')
            ->expectsQuestion('Confirme a senha', 'segredo-fraco')
            ->assertFailed();

        $this->assertDatabaseEmpty('users');
    }

    public function test_the_demo_users_are_never_seeded_in_production(): void
    {
        $this->app['env'] = 'production';

        try {
            (new UserSeeder)->run();
            $this->fail('The seeder ran in production.');
        } catch (RuntimeException) {
            $this->assertDatabaseEmpty('users');
        }
    }
}

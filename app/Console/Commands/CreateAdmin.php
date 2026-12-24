<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Creates an administrator, typically the first one of a new environment. The password is only
 * ever typed at the prompt: as an option it would end up in the shell history.
 */
class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Create an administrator, asking for name, e-mail and password';

    public function handle(): int
    {
        $admin = new User([
            'name' => text('Nome', validate: ['name' => ['required', 'string', 'max:255']]),
            'email' => text('E-mail', validate: ['email' => ['required', 'email', 'max:255', Rule::unique('users')]]),
            'password' => $password = password('Senha', validate: ['password' => ['required', Password::defaults()]]),
        ]);

        password(
            'Confirme a senha',
            validate: fn (string $value) => $value === $password ? null : 'As senhas não conferem.',
        );

        $admin->is_admin = true;
        $admin->save();

        $this->info("Administrador {$admin->email} criado.");

        return self::SUCCESS;
    }
}

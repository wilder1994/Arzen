<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class ProvisionSupportUserCommand extends Command
{
    protected $signature = 'arzen:support-user
                            {--email= : Correo de la cuenta de soporte}
                            {--name=Soporte Arzen : Nombre visible interno}
                            {--password= : Contraseña inicial (si se omite se genera)}
                            {--force : Actualiza la cuenta si ya existe}';

    protected $description = 'Crea o actualiza la cuenta oculta de soporte (is_support). No aparece en Usuarios.';

    public function handle(): int
    {
        $email = strtolower(trim((string) ($this->option('email') ?: env('SUPPORT_USER_EMAIL', ''))));
        $name = trim((string) ($this->option('name') ?: env('SUPPORT_USER_NAME', 'Soporte Arzen')));
        $password = (string) ($this->option('password') ?: env('SUPPORT_USER_PASSWORD', ''));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('Indique un correo válido con --email o SUPPORT_USER_EMAIL.');

            return self::FAILURE;
        }

        $existingByEmail = User::query()->where('email', $email)->first();
        $support = User::query()->where('is_support', true)->orderBy('id')->first();

        if ($existingByEmail && ! $existingByEmail->isSupport()) {
            $this->error('Ese correo ya pertenece a un usuario operativo. Use otro correo.');

            return self::FAILURE;
        }

        if ($support && ($existingByEmail === null || $support->isNot($existingByEmail))) {
            if (! $this->option('force')) {
                $this->error('Ya existe una cuenta de soporte. Use --force para actualizarla.');

                return self::FAILURE;
            }

            $existing = $support;
        } else {
            $existing = $existingByEmail;
        }

        if ($password === '') {
            $password = Str::password(20);
            $this->warn('Contraseña generada (guárdela; no se volverá a mostrar):');
            $this->line($password);
        }

        $payload = [
            'name' => $name !== '' ? $name : 'Soporte Arzen',
            'first_name' => null,
            'last_name' => null,
            'email' => $email,
            'password' => $password,
            'must_change_password' => false,
            'role' => User::ROLE_ADMIN,
            'account_kind' => User::KIND_PLATFORM,
            'is_active' => true,
            'is_support' => true,
            'email_verified_at' => now(),
        ];

        if ($existing) {
            $existing->forceFill($payload)->save();
            $user = $existing->fresh();
            $this->info("Cuenta de soporte actualizada: {$user->email} (id {$user->id}).");
        } else {
            $user = new User;
            $user->forceFill($payload)->save();
            $this->info("Cuenta de soporte creada: {$user->email} (id {$user->id}).");
        }

        $this->line('Actor oculto para la sesión SSO de WCodex. El login con contraseña está deshabilitado.');

        return self::SUCCESS;
    }
}

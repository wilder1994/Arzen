<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Alta opcional de la cuenta de soporte vía env (no se ejecuta en DatabaseSeeder por defecto).
 *
 * SUPPORT_USER_EMAIL=
 * SUPPORT_USER_PASSWORD=
 * SUPPORT_USER_NAME=Soporte Arzen
 */
class SupportUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = trim((string) env('SUPPORT_USER_EMAIL', ''));
        if ($email === '') {
            $this->command?->warn('SupportUserSeeder omitido: falta SUPPORT_USER_EMAIL.');

            return;
        }

        Artisan::call('arzen:support-user', [
            '--email' => $email,
            '--name' => env('SUPPORT_USER_NAME', 'Soporte Arzen'),
            '--password' => env('SUPPORT_USER_PASSWORD', ''),
            '--force' => true,
        ]);

        $this->command?->getOutput()->write(Artisan::output());
    }
}

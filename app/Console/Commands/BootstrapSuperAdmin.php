<?php

namespace App\Console\Commands;

use App\Services\Identity\BootstrapInitialSuperAdmin;
use Illuminate\Console\Command;

class BootstrapSuperAdmin extends Command
{
    protected $signature = 'identity:bootstrap-super-admin';

    protected $description = 'Create the initial Super Admin account from the console';

    public function handle(BootstrapInitialSuperAdmin $bootstrap): int
    {
        $name = $this->ask('Name');
        $email = $this->ask('Email');
        $phone = $this->ask('Phone number (starts with 01)');
        $password = $this->secret('Password');
        $passwordConfirmation = $this->secret('Confirm password');

        if ($password !== $passwordConfirmation) {
            $this->error('Password confirmation does not match.');

            return self::FAILURE;
        }

        $user = $bootstrap->handle(
            (string) $name,
            (string) $email,
            (string) $phone,
            (string) $password,
            (string) $passwordConfirmation,
        );

        $this->info("Initial Super Admin account created for {$user->email}.");

        return self::SUCCESS;
    }
}

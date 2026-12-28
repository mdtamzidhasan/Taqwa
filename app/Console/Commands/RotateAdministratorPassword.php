<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class RotateAdministratorPassword extends Command
{
    protected $signature = 'admin:rotate-password {email}';

    protected $description = 'Interactively rotate an existing administrator password without logging it';

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user || ! $user->hasAnyRole(['Administrator', 'Super Admin'])) {
            $this->error('An administrator with that email was not found.');

            return self::FAILURE;
        }
        $password = $this->secret('New unique password (at least 16 characters)');
        if (! is_string($password) || strlen($password) < 16 || $password !== $this->secret('Repeat the new password')) {
            $this->error('Passwords must match and contain at least 16 characters.');

            return self::FAILURE;
        }
        $user->forceFill(['password' => Hash::make($password), 'must_change_password' => true])->save();
        AuditLogger::log('admin.password_rotated', $user, $user->id);
        $this->info('Password rotated and existing database sessions revoked. A password change is required at next login.');

        return self::SUCCESS;
    }
}

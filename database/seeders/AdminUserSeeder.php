<?php

namespace Database\Seeders;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the default administrator account used to log in and manage the
     * platform for the first time. Override via env vars for a real
     * deployment; change the password immediately after first login.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@taqwa.test');
        $phone = env('ADMIN_PHONE', '01700000000');
        $password = env('ADMIN_PASSWORD', 'Password@123');

        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'System Administrator',
                'phone' => $phone,
                'password' => Hash::make($password),
                'status' => UserStatus::Active,
                'preferred_locale' => 'bn',
                'approved_at' => now(),
            ]
        );

        $admin->assignRole('Administrator');
    }
}

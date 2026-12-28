<?php

namespace Database\Seeders;

use App\Enums\UserStatus;
use App\Models\User;
use App\Support\BangladeshiPhoneNumber;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('administrator.email');
        $phone = BangladeshiPhoneNumber::normalize(config('administrator.phone'));
        $password = config('administrator.password');
        if (app()->environment('testing')) {
            $email ??= 'admin@taqwa.test';
            $phone ??= '01700000000';
            $password ??= 'Testing-Only-Password-123!';
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $phone || ! is_string($password)
            || strlen($password) < 16 || $password === 'Password@123') {
            throw new RuntimeException('Set ADMIN_EMAIL, a valid ADMIN_PHONE and a unique ADMIN_PASSWORD of at least 16 characters before seeding.');
        }
        $admin = User::firstOrCreate(['email' => $email], [
            'name' => 'System Administrator', 'phone' => $phone,
            'password' => Hash::make($password), 'status' => UserStatus::Active,
            'preferred_locale' => 'bn', 'approved_at' => now(), 'must_change_password' => true,
        ]);
        if (Hash::check('Password@123', $admin->password)) {
            throw new RuntimeException('Existing administrator uses the old default password. Rotate it explicitly before deployment.');
        }
        $admin->assignRole('Administrator');
    }
}

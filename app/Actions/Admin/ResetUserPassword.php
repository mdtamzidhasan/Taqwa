<?php

namespace App\Actions\Admin;

use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ResetUserPassword
{
    /**
     * Generate a temporary password for a user, forcing them to change it
     * on their next login. Returns the plaintext temporary password so the
     * administrator can hand it to the member out-of-band (it is never
     * stored or logged in plaintext).
     */
    public function handle(User $user, User $admin): string
    {
        Gate::forUser($admin)->authorize('update', $user);
        abort_if($admin->is($user), 403, __('Use the profile password form to change your own password.'));

        $temporaryPassword = Str::password(12);

        $user->forceFill([
            'password' => Hash::make($temporaryPassword),
            'must_change_password' => true,
        ])->save();

        AuditLogger::log('user.password_reset_by_admin', $user, $admin->id);

        return $temporaryPassword;
    }
}

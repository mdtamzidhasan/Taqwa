<?php

namespace App\Policies;

use App\Models\User;
use Spatie\Permission\Models\Permission;

class PermissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('permission.manage');
    }

    public function view(User $user, Permission $permission): bool
    {
        return $user->can('permission.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('permission.manage');
    }

    public function update(User $user, Permission $permission): bool
    {
        return $user->can('permission.manage');
    }

    /**
     * Whether the permission's name may be changed. System permissions are
     * relied upon by hardcoded checks throughout the codebase.
     */
    public function rename(User $user, Permission $permission): bool
    {
        return $this->update($user, $permission)
            && ! in_array($permission->name, config('permissions.protected'), true);
    }
}

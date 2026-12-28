<?php

namespace App\Policies;

use App\Models\User;
use App\Support\PermissionEscalationGuard;
use Spatie\Permission\Models\Role;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('role.manage');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->can('role.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('role.manage');
    }

    public function update(User $user, Role $role): bool
    {
        return $user->can('role.manage');
    }

    public function delete(User $user, Role $role): bool
    {
        if (! $user->can('role.manage')) {
            return false;
        }

        if (in_array($role->name, config('permissions.protected_roles'), true)) {
            return false;
        }

        return $role->users()->count() === 0;
    }

    /**
     * Whether $user may grant/revoke the given role on another user.
     * Only current holders of a protected role (e.g. Super Admin) may grant
     * or remove that same role from anyone.
     */
    public function assign(User $user, Role $role): bool
    {
        if (! $user->can('user.assign-role')) {
            return false;
        }

        if (in_array($role->name, config('permissions.protected_roles'), true)) {
            return $user->hasRole($role->name);
        }

        return PermissionEscalationGuard::disallowed($user, $role->permissions()->pluck('name')->all()) === [];
    }
}

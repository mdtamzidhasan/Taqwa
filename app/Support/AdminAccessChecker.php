<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

class AdminAccessChecker
{
    /**
     * Whether the given set of roles (by id) would grant administration
     * dashboard access — either directly via 'dashboard.view' or through the
     * unconditional Super Admin bypass.
     */
    public static function rolesGrantAdminAccess(array $roleIds): bool
    {
        return Role::query()
            ->whereIn('id', $roleIds)
            ->get()
            ->contains(fn (Role $role) => $role->name === 'Super Admin' || $role->hasPermissionTo('dashboard.view'));
    }

    /**
     * Whether the given set of direct permission names includes admin access.
     */
    public static function permissionsGrantAdminAccess(Collection|array $permissionNames): bool
    {
        return Collection::make($permissionNames)->contains('dashboard.view');
    }
}

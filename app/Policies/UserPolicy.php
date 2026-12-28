<?php

namespace App\Policies;

use App\Models\User;
use App\Support\PermissionEscalationGuard;

/**
 * Admin management of other user accounts.
 *
 * Holders of a protected role (e.g. Super Admin) can only be edited or
 * deleted by someone who holds that same role, mirroring RolePolicy::assign().
 * Note: Gate::before grants Super Admin every ability, so the self-delete
 * guard is also enforced in the controller.
 */
class UserPolicy
{
    public function view(User $actor, User $target): bool
    {
        return $actor->can('user.view');
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->can('user.update') && $this->mayManage($actor, $target);
    }

    public function delete(User $actor, User $target): bool
    {
        return $actor->can('user.delete')
            && ! $actor->is($target)
            && $this->mayManage($actor, $target);
    }

    // Updating credentials is equivalent to taking over the target account.
    // A delegated operator may only manage accounts within their permission scope.
    protected function mayManage(User $actor, User $target): bool
    {
        foreach (config('permissions.protected_roles', []) as $role) {
            if ($target->hasRole($role) && ! $actor->hasRole($role)) {
                return false;
            }
        }

        return PermissionEscalationGuard::disallowed($actor, $target->getAllPermissions()->pluck('name')->all()) === [];
    }
}

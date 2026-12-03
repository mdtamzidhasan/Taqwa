<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Collection;

class PermissionEscalationGuard
{
    /**
     * Filter the requested permission names down to those the acting user is
     * actually allowed to grant: Super Admin may grant anything, everyone
     * else may only grant permissions they already hold themselves.
     *
     * @param  array<int, string>  $requestedNames
     * @return array<int, string> the subset of $requestedNames that are NOT allowed
     */
    public static function disallowed(User $actor, array $requestedNames): array
    {
        if ($actor->hasRole('Super Admin')) {
            return [];
        }

        return Collection::make($requestedNames)
            ->reject(fn (string $name) => $actor->can($name))
            ->values()
            ->all();
    }
}

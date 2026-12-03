<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignUserRolesRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class UserRoleController extends Controller
{
    public function edit(User $user): View
    {
        Gate::authorize('user.assign-role');

        $roles = Role::query()->orderBy('name')->get();

        return view('admin.users.roles', [
            'targetUser' => $user,
            'roles' => $roles,
            'userRoleIds' => $user->roles()->pluck('id')->all(),
            'effectivePermissions' => $user->getAllPermissions()->pluck('name')->sort()->values(),
            'directPermissionNames' => $user->getDirectPermissions()->pluck('name')->sort()->values(),
        ]);
    }

    public function update(AssignUserRolesRequest $request, User $user): RedirectResponse
    {
        $oldRoles = $user->roles()->pluck('name')->all();

        $roles = Role::query()->whereIn('id', $request->input('roles', []))->pluck('name')->all();
        $user->syncRoles($roles);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        AuditLogger::log('user.roles_synced', $user, $request->user()->id, [
            'roles' => $oldRoles,
        ], [
            'roles' => $roles,
        ]);

        return redirect()->route('admin.users.roles.edit', $user)->with('status', __('Roles updated.'));
    }
}

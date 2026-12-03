<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignUserPermissionsRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\PermissionRegistrar;

class UserPermissionController extends Controller
{
    public function edit(User $user): View
    {
        Gate::authorize('permission.manage');

        return view('admin.users.permissions', [
            'targetUser' => $user,
            'groupedPermissions' => config('permissions.groups'),
            'directPermissionNames' => $user->getDirectPermissions()->pluck('name')->all(),
            'rolePermissionNames' => $user->getPermissionsViaRoles()->pluck('name')->all(),
        ]);
    }

    public function update(AssignUserPermissionsRequest $request, User $user): RedirectResponse
    {
        $old = $user->getDirectPermissions()->pluck('name')->all();
        $new = $request->input('permissions', []);

        $user->syncPermissions($new);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        AuditLogger::log('user.direct_permissions_synced', $user, $request->user()->id, [
            'permissions' => $old,
        ], [
            'permissions' => $new,
        ]);

        return redirect()->route('admin.users.permissions.edit', $user)->with('status', __('Direct permissions updated.'));
    }
}

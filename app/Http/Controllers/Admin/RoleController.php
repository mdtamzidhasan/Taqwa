<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Services\Audit\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Role::class);

        $roles = Role::query()
            ->withCount(['permissions', 'users'])
            ->orderBy('name')
            ->get();

        return view('admin.roles.index', [
            'roles' => $roles,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Role::class);

        return view('admin.roles.create', [
            'groupedPermissions' => $this->groupedPermissions(),
        ]);
    }

    public function store(StoreRoleRequest $request): RedirectResponse
    {
        $role = Role::create([
            'name' => $request->string('name')->trim()->value(),
            'guard_name' => 'web',
        ]);

        $role->syncPermissions($request->input('permissions', []));

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        AuditLogger::log('role.created', $role, $request->user()->id, [], [
            'name' => $role->name,
            'permissions' => $request->input('permissions', []),
        ]);

        return redirect()->route('admin.roles.index')->with('status', __('Role created.'));
    }

    public function edit(Role $role): View
    {
        Gate::authorize('update', $role);

        return view('admin.roles.edit', [
            'role' => $role,
            'groupedPermissions' => $this->groupedPermissions(),
            'rolePermissionNames' => $role->permissions()->pluck('name')->all(),
        ]);
    }

    public function update(UpdateRoleRequest $request, Role $role): RedirectResponse
    {
        $oldPermissions = $role->permissions()->pluck('name')->all();

        $role->update(['name' => $request->string('name')->trim()->value()]);
        $role->syncPermissions($request->input('permissions', []));

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        AuditLogger::log('role.updated', $role, $request->user()->id, [
            'permissions' => $oldPermissions,
        ], [
            'name' => $role->name,
            'permissions' => $request->input('permissions', []),
        ]);

        return redirect()->route('admin.roles.index')->with('status', __('Role updated.'));
    }

    public function destroy(Role $role): RedirectResponse
    {
        // Checked unconditionally, before the policy, since Super Admin's
        // Gate::before bypass would otherwise defeat this protection.
        abort_if(in_array($role->name, config('permissions.protected_roles'), true), 403, __('This role is protected and cannot be deleted.'));

        Gate::authorize('delete', $role);

        $name = $role->name;
        $role->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        AuditLogger::log('role.deleted', null, request()->user()->id, ['name' => $name], []);

        return redirect()->route('admin.roles.index')->with('status', __('Role deleted.'));
    }

    protected function groupedPermissions(): array
    {
        return config('permissions.groups');
    }
}

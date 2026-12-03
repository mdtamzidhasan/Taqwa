<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePermissionRequest;
use App\Http\Requests\Admin\UpdatePermissionRequest;
use App\Services\Audit\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class PermissionController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Permission::class);

        $permissions = Permission::query()
            ->withCount('roles')
            ->orderBy('name')
            ->get();

        return view('admin.permissions.index', [
            'permissions' => $permissions,
            'groups' => config('permissions.groups'),
            'protected' => config('permissions.protected'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Permission::class);

        return view('admin.permissions.create', [
            'groups' => array_keys(config('permissions.groups')),
        ]);
    }

    public function store(StorePermissionRequest $request): RedirectResponse
    {
        $permission = Permission::create([
            'name' => $request->string('name')->trim()->lower()->value(),
            'guard_name' => 'web',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        AuditLogger::log('permission.created', $permission, $request->user()->id, [], [
            'name' => $permission->name,
        ]);

        return redirect()->route('admin.permissions.index')->with('status', __('Permission created.'));
    }

    public function edit(Permission $permission): View
    {
        Gate::authorize('update', $permission);

        return view('admin.permissions.edit', [
            'permission' => $permission,
            'renamable' => request()->user()->can('rename', $permission),
        ]);
    }

    public function update(UpdatePermissionRequest $request, Permission $permission): RedirectResponse
    {
        $oldName = $permission->name;

        $permission->update(['name' => $request->string('name')->trim()->lower()->value()]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        AuditLogger::log('permission.updated', $permission, $request->user()->id, [
            'name' => $oldName,
        ], [
            'name' => $permission->name,
        ]);

        return redirect()->route('admin.permissions.index')->with('status', __('Permission updated.'));
    }
}

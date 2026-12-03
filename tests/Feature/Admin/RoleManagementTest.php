<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function seedPermissions(array $names): void
    {
        foreach ($names as $name) {
            Permission::findOrCreate($name, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function userWithPermissions(array $names): User
    {
        $this->seedPermissions($names);

        $role = Role::findOrCreate('TestRole-'.uniqid(), 'web');
        $role->syncPermissions($names);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_guest_cannot_access_role_management(): void
    {
        $this->get(route('admin.roles.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_access_role_management(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.roles.index'))->assertForbidden();
    }

    public function test_authorized_user_can_view_roles_list(): void
    {
        $admin = $this->userWithPermissions(['dashboard.view', 'role.manage']);

        $this->actingAs($admin)->get(route('admin.roles.index'))->assertOk();
    }

    public function test_authorized_user_can_create_a_role(): void
    {
        $admin = $this->userWithPermissions(['dashboard.view', 'role.manage', 'program.view']);

        $response = $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'Editor',
            'permissions' => ['program.view'],
        ]);

        $response->assertRedirect(route('admin.roles.index'));

        $role = Role::where('name', 'Editor')->first();
        $this->assertNotNull($role);
        $this->assertTrue($role->hasPermissionTo('program.view'));
    }

    public function test_permissions_can_be_assigned_to_a_role(): void
    {
        $admin = $this->userWithPermissions(['dashboard.view', 'role.manage', 'program.view', 'program.create']);
        $role = Role::findOrCreate('Editor', 'web');

        $response = $this->actingAs($admin)->put(route('admin.roles.update', $role), [
            'name' => 'Editor',
            'permissions' => ['program.view', 'program.create'],
        ]);

        $response->assertRedirect(route('admin.roles.index'));

        $role->refresh();
        $this->assertTrue($role->hasPermissionTo('program.view'));
        $this->assertTrue($role->hasPermissionTo('program.create'));
    }

    public function test_super_admin_role_cannot_be_deleted(): void
    {
        $this->seedPermissions(['dashboard.view', 'role.manage']);
        $superAdminRole = Role::findOrCreate('Super Admin', 'web');

        $admin = User::factory()->create();
        $admin->assignRole($superAdminRole);

        $response = $this->actingAs($admin)->delete(route('admin.roles.destroy', $superAdminRole));

        $response->assertForbidden();
        $this->assertNotNull(Role::find($superAdminRole->id));
    }

    public function test_a_role_with_assigned_users_cannot_be_deleted(): void
    {
        $admin = $this->userWithPermissions(['dashboard.view', 'role.manage']);
        $role = Role::findOrCreate('Editor', 'web');

        $otherUser = User::factory()->create();
        $otherUser->assignRole($role);

        $response = $this->actingAs($admin)->delete(route('admin.roles.destroy', $role));

        $response->assertForbidden();
        $this->assertNotNull(Role::find($role->id));
    }

    public function test_an_unused_role_can_be_deleted(): void
    {
        $admin = $this->userWithPermissions(['dashboard.view', 'role.manage']);
        $role = Role::findOrCreate('Unused', 'web');

        $response = $this->actingAs($admin)->delete(route('admin.roles.destroy', $role));

        $response->assertRedirect(route('admin.roles.index'));
        $this->assertNull(Role::find($role->id));
    }

    public function test_admin_cannot_grant_a_permission_they_do_not_hold(): void
    {
        $this->seedPermissions(['dashboard.view', 'role.manage', 'settings.manage']);

        $role = Role::findOrCreate('Limited-Admin', 'web');
        $role->syncPermissions(['dashboard.view', 'role.manage']);

        $admin = User::factory()->create();
        $admin->assignRole($role);

        $response = $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'Escalated',
            'permissions' => ['settings.manage'],
        ]);

        $response->assertSessionHasErrors('permissions');
        $this->assertNull(Role::where('name', 'Escalated')->first());
    }

    public function test_super_admin_can_grant_any_permission(): void
    {
        $this->seedPermissions(['dashboard.view', 'settings.manage', 'role.manage']);

        $superAdminRole = Role::findOrCreate('Super Admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole($superAdminRole);

        $response = $this->actingAs($admin)->post(route('admin.roles.store'), [
            'name' => 'Anything',
            'permissions' => ['settings.manage'],
        ]);

        $response->assertRedirect(route('admin.roles.index'));
        $this->assertNotNull(Role::where('name', 'Anything')->first());
    }
}

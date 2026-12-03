<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserPermissionAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function seedPermissions(array $names): void
    {
        foreach ($names as $name) {
            Permission::findOrCreate($name, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function adminWithPermissions(array $names): User
    {
        $this->seedPermissions($names);

        $role = Role::findOrCreate('TestAdmin-'.uniqid(), 'web');
        $role->syncPermissions($names);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_unauthorized_user_cannot_access_the_advanced_interface(): void
    {
        $user = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($user)->get(route('admin.users.permissions.edit', $target))->assertForbidden();
    }

    public function test_authorized_admin_can_grant_a_direct_permission(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'permission.manage', 'program.view']);
        $target = User::factory()->create();

        $response = $this->actingAs($admin)->put(route('admin.users.permissions.update', $target), [
            'permissions' => ['program.view'],
        ]);

        $response->assertRedirect(route('admin.users.permissions.edit', $target));
        $this->assertTrue($target->fresh()->hasDirectPermission('program.view'));
    }

    public function test_admin_cannot_grant_a_direct_permission_they_do_not_hold(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'permission.manage']);
        $this->seedPermissions(['settings.manage']);
        $target = User::factory()->create();

        $response = $this->actingAs($admin)->put(route('admin.users.permissions.update', $target), [
            'permissions' => ['settings.manage'],
        ]);

        $response->assertSessionHasErrors('permissions');
        $this->assertFalse($target->fresh()->hasDirectPermission('settings.manage'));
    }

    public function test_admin_cannot_remove_their_own_admin_access_via_direct_permissions(): void
    {
        $this->seedPermissions(['dashboard.view', 'permission.manage']);

        $admin = User::factory()->create();
        $admin->givePermissionTo(['dashboard.view', 'permission.manage']);

        $response = $this->actingAs($admin)->put(route('admin.users.permissions.update', $admin), [
            'permissions' => ['permission.manage'],
        ]);

        $response->assertSessionHasErrors('permissions');
        $this->assertTrue($admin->fresh()->hasDirectPermission('dashboard.view'));
    }
}

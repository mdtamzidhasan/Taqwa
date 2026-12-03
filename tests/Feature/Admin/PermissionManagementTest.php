<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PermissionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function adminWithPermissions(array $names): User
    {
        foreach ($names as $name) {
            Permission::findOrCreate($name, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::findOrCreate('TestAdmin-'.uniqid(), 'web');
        $role->syncPermissions($names);

        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    public function test_unauthorized_user_cannot_manage_permissions(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('admin.permissions.index'))->assertForbidden();
    }

    public function test_authorized_admin_can_create_a_permission(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'permission.manage']);

        $response = $this->actingAs($admin)->post(route('admin.permissions.store'), [
            'name' => 'reports.view',
        ]);

        $response->assertRedirect(route('admin.permissions.index'));
        $this->assertNotNull(Permission::where('name', 'reports.view')->first());
    }

    public function test_system_permission_cannot_be_renamed(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'permission.manage']);
        $permission = Permission::findOrCreate('donation.view', 'web');

        $response = $this->actingAs($admin)->put(route('admin.permissions.update', $permission), [
            'name' => 'donation.viewing',
        ]);

        $response->assertSessionHasErrors('name');
        $this->assertSame('donation.view', $permission->fresh()->name);
    }

    public function test_custom_permission_can_be_renamed(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'permission.manage']);
        $permission = Permission::findOrCreate('custom.thing', 'web');

        $response = $this->actingAs($admin)->put(route('admin.permissions.update', $permission), [
            'name' => 'custom.renamed',
        ]);

        $response->assertRedirect(route('admin.permissions.index'));
        $this->assertSame('custom.renamed', $permission->fresh()->name);
    }
}

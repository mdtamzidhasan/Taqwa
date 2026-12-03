<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserRoleAssignmentTest extends TestCase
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

    public function test_unauthorized_user_cannot_assign_roles(): void
    {
        $user = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($user)->get(route('admin.users.roles.edit', $target))->assertForbidden();
    }

    public function test_authorized_admin_can_assign_a_role_to_a_user(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'user.assign-role']);
        Role::findOrCreate('Member', 'web');
        $target = User::factory()->create();

        $member = Role::findByName('Member', 'web');

        $response = $this->actingAs($admin)->put(route('admin.users.roles.update', $target), [
            'roles' => [$member->id],
        ]);

        $response->assertRedirect(route('admin.users.roles.edit', $target));
        $this->assertTrue($target->fresh()->hasRole('Member'));
    }

    public function test_effective_permissions_combine_role_and_direct_permissions(): void
    {
        $this->seedPermissions(['program.view', 'program.create']);

        $role = Role::findOrCreate('Editor', 'web');
        $role->syncPermissions(['program.view']);

        $target = User::factory()->create();
        $target->assignRole($role);
        $target->givePermissionTo('program.create');

        $effective = $target->getAllPermissions()->pluck('name')->all();

        $this->assertContains('program.view', $effective);
        $this->assertContains('program.create', $effective);
    }

    public function test_non_super_admin_cannot_grant_the_super_admin_role(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'user.assign-role']);
        $superAdminRole = Role::findOrCreate('Super Admin', 'web');
        $target = User::factory()->create();

        $response = $this->actingAs($admin)->put(route('admin.users.roles.update', $target), [
            'roles' => [$superAdminRole->id],
        ]);

        $response->assertSessionHasErrors('roles');
        $this->assertFalse($target->fresh()->hasRole('Super Admin'));
    }

    public function test_super_admin_can_grant_the_super_admin_role(): void
    {
        $this->seedPermissions(['dashboard.view', 'user.assign-role']);
        $superAdminRole = Role::findOrCreate('Super Admin', 'web');

        $admin = User::factory()->create();
        $admin->assignRole($superAdminRole);

        $target = User::factory()->create();

        $response = $this->actingAs($admin)->put(route('admin.users.roles.update', $target), [
            'roles' => [$superAdminRole->id],
        ]);

        $response->assertRedirect(route('admin.users.roles.edit', $target));
        $this->assertTrue($target->fresh()->hasRole('Super Admin'));
    }

    public function test_admin_cannot_remove_their_own_final_administration_access(): void
    {
        $this->seedPermissions(['dashboard.view', 'user.assign-role']);
        $role = Role::findOrCreate('SoleAdminRole', 'web');
        $role->syncPermissions(['dashboard.view', 'user.assign-role']);

        $admin = User::factory()->create();
        $admin->assignRole($role);

        $response = $this->actingAs($admin)->put(route('admin.users.roles.update', $admin), [
            'roles' => [],
        ]);

        $response->assertSessionHasErrors('roles');
        $this->assertTrue($admin->fresh()->hasRole('SoleAdminRole'));
    }

    public function test_admin_can_remove_their_own_admin_access_if_another_role_still_grants_it(): void
    {
        $this->seedPermissions(['dashboard.view', 'user.assign-role']);

        $roleA = Role::findOrCreate('RoleA', 'web');
        $roleA->syncPermissions(['dashboard.view', 'user.assign-role']);

        $roleB = Role::findOrCreate('RoleB', 'web');
        $roleB->syncPermissions(['dashboard.view', 'user.assign-role']);

        $admin = User::factory()->create();
        $admin->assignRole([$roleA, $roleB]);

        $response = $this->actingAs($admin)->put(route('admin.users.roles.update', $admin), [
            'roles' => [$roleB->id],
        ]);

        $response->assertRedirect(route('admin.users.roles.edit', $admin));
        $this->assertFalse($admin->fresh()->hasRole('RoleA'));
        $this->assertTrue($admin->fresh()->hasRole('RoleB'));
    }
}

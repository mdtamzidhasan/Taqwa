<?php

namespace Tests\Feature\Admin;

use App\Enums\UserStatus;
use App\Models\AuditLog;
use App\Models\MemberProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UserManagementTest extends TestCase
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

    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Updated Name',
            'phone' => '01711111111',
            'email' => 'updated@example.com',
            'status' => 'active',
            'preferred_locale' => 'en',
        ], $overrides);
    }

    public function test_admin_with_view_permission_can_see_user_details(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'user.view']);
        $target = User::factory()->create(['name' => 'Karim Mia']);
        MemberProfile::factory()->for($target)->create(['occupation' => 'Farmer']);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $target))
            ->assertOk()
            ->assertSee('Karim Mia')
            ->assertSee('Farmer')
            ->assertDontSee(route('admin.users.edit', $target))
            ->assertDontSee(route('admin.users.destroy', $target));
    }

    public function test_user_without_permission_cannot_view_edit_or_delete(): void
    {
        $user = $this->adminWithPermissions(['dashboard.view']);
        $target = User::factory()->create();

        $this->actingAs($user)->get(route('admin.users.show', $target))->assertForbidden();
        $this->actingAs($user)->get(route('admin.users.edit', $target))->assertForbidden();
        $this->actingAs($user)->put(route('admin.users.update', $target), $this->validPayload())->assertForbidden();
        $this->actingAs($user)->delete(route('admin.users.destroy', $target))->assertForbidden();

        $this->assertNotSoftDeleted($target);
    }

    public function test_admin_can_edit_user_and_member_profile(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'user.view', 'user.update']);
        $target = User::factory()->create();

        $this->actingAs($admin)->get(route('admin.users.edit', $target))->assertOk();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $target), $this->validPayload([
                'phone' => '+8801711111111',
                'status' => 'suspended',
                'occupation' => 'Engineer',
                'date_of_birth' => '1990-05-01',
            ]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('admin.users.show', $target));

        $target->refresh();
        $this->assertSame('Updated Name', $target->name);
        $this->assertSame('01711111111', $target->phone);
        $this->assertSame('updated@example.com', $target->email);
        $this->assertSame(UserStatus::Suspended, $target->status);
        $this->assertSame('Engineer', $target->memberProfile->occupation);

        $log = AuditLog::where('action', 'user.updated')->first();
        $this->assertNotNull($log);
        $this->assertSame('Updated Name', $log->new_values['name']);
        $this->assertContains('occupation', $log->new_values['profile_fields']);
    }

    public function test_edit_without_profile_data_does_not_create_an_empty_profile(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'user.update']);
        $target = User::factory()->create();

        $this->actingAs($admin)->put(route('admin.users.update', $target), $this->validPayload());

        $this->assertNull($target->fresh()->memberProfile);
    }

    public function test_phone_and_email_must_be_unique(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'user.update']);
        $other = User::factory()->create(['phone' => '01722222222', 'email' => 'taken@example.com']);
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $target), $this->validPayload(['phone' => $other->phone, 'email' => $other->email]))
            ->assertSessionHasErrors(['phone', 'email']);
    }

    public function test_admin_cannot_suspend_themselves(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'user.update']);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), $this->validPayload(['status' => 'suspended']))
            ->assertSessionHasErrors('status');

        $this->assertSame(UserStatus::Active, $admin->fresh()->status);
    }

    public function test_admin_can_delete_a_user(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'user.view', 'user.delete']);
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $target))
            ->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted($target);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.deleted', 'auditable_id' => $target->id]);
    }

    public function test_admin_cannot_delete_themselves(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'user.delete']);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertForbidden();

        $this->assertNotSoftDeleted($admin);
    }

    public function test_super_admin_cannot_delete_themselves_either(): void
    {
        $super = User::factory()->create();
        $super->assignRole(Role::findOrCreate('Super Admin', 'web'));

        $this->actingAs($super)->delete(route('admin.users.destroy', $super))->assertForbidden();

        $this->assertNotSoftDeleted($super);
    }

    public function test_regular_admin_cannot_edit_or_delete_a_super_admin(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'user.view', 'user.update', 'user.delete']);
        $super = User::factory()->create();
        $super->assignRole(Role::findOrCreate('Super Admin', 'web'));

        $this->actingAs($admin)->get(route('admin.users.edit', $super))->assertForbidden();
        $this->actingAs($admin)->put(route('admin.users.update', $super), $this->validPayload())->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.users.destroy', $super))->assertForbidden();

        $this->assertNotSoftDeleted($super);
    }

    public function test_super_admin_can_delete_another_super_admin(): void
    {
        $role = Role::findOrCreate('Super Admin', 'web');
        $super = User::factory()->create();
        $super->assignRole($role);
        $otherSuper = User::factory()->create();
        $otherSuper->assignRole($role);

        $this->actingAs($super)->delete(route('admin.users.destroy', $otherSuper))->assertRedirect(route('admin.users.index'));

        $this->assertSoftDeleted($otherSuper);
    }

    public function test_users_list_links_to_details_page_only(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'user.view', 'user.update', 'user.delete']);
        $target = User::factory()->create();

        // Edit and Delete live on the details page, not in the list.
        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee(route('admin.users.show', $target))
            ->assertDontSee(route('admin.users.edit', $target))
            ->assertDontSee('confirm-delete-user');
    }
}

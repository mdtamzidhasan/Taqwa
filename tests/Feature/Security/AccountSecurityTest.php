<?php

namespace Tests\Feature\Security;

use App\Actions\Admin\ResetUserPassword;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function operator(array $permissions): User
    {
        $user = User::factory()->create();
        foreach (array_merge(['dashboard.view'], $permissions) as $permission) {
            Permission::findOrCreate($permission, 'web');
            $user->givePermissionTo($permission);
        }

        return $user;
    }

    public function test_limited_admin_cannot_reset_a_super_admin_password_through_the_action(): void
    {
        $admin = $this->operator(['user.update']);
        $owner = User::factory()->create();
        $owner->assignRole(Role::findOrCreate('Super Admin', 'web'));
        $passwordHash = $owner->getRawOriginal('password');

        try {
            app(ResetUserPassword::class)->handle($owner, $admin);
            $this->fail('Protected account password was changed.');
        } catch (AuthorizationException) {
            $this->assertSame($passwordHash, $owner->fresh()->getRawOriginal('password'));
        }
    }

    public function test_limited_admin_cannot_reset_a_super_admin_password_through_http(): void
    {
        $admin = $this->operator(['user.update']);
        $owner = User::factory()->create();
        $owner->assignRole(Role::findOrCreate('Super Admin', 'web'));

        $this->actingAs($admin)->post(route('admin.users.reset-password.store'), ['identifier' => $owner->email])->assertForbidden();
        $this->assertFalse($owner->fresh()->must_change_password);
    }

    public function test_limited_admin_cannot_take_over_a_higher_permission_non_protected_account(): void
    {
        $admin = $this->operator(['user.update']);
        $target = $this->operator(['settings.manage']);

        $this->actingAs($admin)->post(route('admin.users.reset-password.store'), ['identifier' => $target->email])->assertForbidden();
        $this->put(route('admin.users.update', $target), [
            'name' => $target->name, 'phone' => $target->phone, 'email' => 'takeover@example.com', 'status' => 'active', 'preferred_locale' => 'en',
        ])->assertForbidden();
        $this->assertSame($target->email, $target->fresh()->email);
    }

    public function test_admin_cannot_bypass_self_service_password_confirmation_via_admin_endpoints(): void
    {
        $admin = $this->operator(['user.update']);
        $this->actingAs($admin)->post(route('admin.users.reset-password.store'), ['identifier' => $admin->email])->assertForbidden();
        $this->put(route('admin.users.update', $admin), [
            'name' => $admin->name, 'phone' => $admin->phone, 'email' => 'changed@example.com', 'status' => 'active', 'preferred_locale' => 'en',
        ])->assertSessionHasErrors('current_password');
        $this->assertSame($admin->email, $admin->fresh()->email);
    }

    public function test_roles_cannot_grant_permissions_the_actor_does_not_hold(): void
    {
        $admin = $this->operator(['user.assign-role']);
        Permission::findOrCreate('settings.manage', 'web');
        $role = Role::findOrCreate('Powerful Editor', 'web');
        $role->givePermissionTo('settings.manage');

        $this->actingAs($admin)->put(route('admin.users.roles.update', $admin), ['roles' => [$role->id]])->assertSessionHasErrors('roles');
        $this->assertFalse($admin->fresh()->hasRole($role));
        $this->assertFalse($admin->fresh()->can('settings.manage'));
    }

    public function test_omitting_a_protected_role_cannot_remove_it_from_another_account(): void
    {
        $admin = $this->operator(['user.assign-role']);
        $owner = User::factory()->create();
        $owner->assignRole(Role::findOrCreate('Super Admin', 'web'));

        $this->actingAs($admin)->put(route('admin.users.roles.update', $owner), ['roles' => []])->assertSessionHasErrors('roles');
        $this->assertTrue($owner->fresh()->hasRole('Super Admin'));
    }

    public function test_limited_permission_manager_cannot_change_protected_account_permissions(): void
    {
        $admin = $this->operator(['permission.manage']);
        $owner = User::factory()->create();
        $owner->assignRole(Role::findOrCreate('Super Admin', 'web'));

        $this->actingAs($admin)->put(route('admin.users.permissions.update', $owner), ['permissions' => []])->assertForbidden();
    }

    public function test_reserved_role_names_cannot_be_created_or_used_to_rename_an_existing_role(): void
    {
        $admin = $this->operator(['role.manage']);
        $role = Role::findOrCreate('Ordinary Role', 'web');

        $this->actingAs($admin)->post(route('admin.roles.store'), ['name' => ' Super Admin ', 'permissions' => []])->assertSessionHasErrors('name');
        $this->put(route('admin.roles.update', $role), ['name' => 'Super Admin', 'permissions' => []])->assertSessionHasErrors('name');
        $this->assertFalse(Role::where('name', 'Super Admin')->exists());
        $this->assertSame('Ordinary Role', $role->fresh()->name);
    }

    public function test_invalid_role_permission_arrays_return_validation_errors(): void
    {
        $admin = $this->operator(['role.manage', 'user.assign-role', 'permission.manage']);
        $target = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.roles.store'), ['name' => 'Invalid', 'permissions' => 'not-an-array'])->assertSessionHasErrors('permissions');
        $this->put(route('admin.users.roles.update', $target), ['roles' => 'not-an-array'])->assertSessionHasErrors('roles');
        $this->put(route('admin.users.permissions.update', $target), ['permissions' => [['invalid']]])->assertSessionHasErrors('permissions.0');
    }

    public function test_contact_changes_require_the_current_password(): void
    {
        $user = User::factory()->create();
        $payload = ['name' => $user->name, 'phone' => '01712345678', 'email' => 'new-address@example.com'];

        $this->actingAs($user)->patch('/profile', $payload)->assertSessionHasErrors('current_password');
        $this->patch('/profile', $payload + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->assertSame($user->email, $user->fresh()->email);

        $this->patch('/profile', $payload + ['current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame('new-address@example.com', $user->fresh()->email);
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_equivalent_contact_details_and_profile_only_changes_do_not_require_password(): void
    {
        $user = User::factory()->create(['phone' => '01712345678']);
        $this->actingAs($user)->patch('/profile', ['name' => 'Changed Name', 'phone' => '+8801712345678', 'email' => strtoupper($user->email), 'company' => 'Example'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Example', $user->fresh()->memberProfile->company);
    }

    public function test_password_reset_responses_do_not_reveal_account_existence_or_resend_status(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        foreach ([$user->email, $user->email, 'unregistered@example.com'] as $email) {
            $this->from('/forgot-password')->post('/forgot-password', ['email' => $email])
                ->assertRedirect('/forgot-password')->assertSessionHasNoErrors()->assertSessionHas('status', __('passwords.sent'));
        }
        Notification::assertSentToTimes($user, ResetPasswordNotification::class, 1);
    }

    public function test_password_reset_requests_are_limited_by_ip_even_for_different_addresses(): void
    {
        Notification::fake();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', ['email' => 'unknown'.$i.'@example.com'])->assertRedirect();
        }
        $this->post('/forgot-password', ['email' => 'another@example.com'])->assertTooManyRequests();
    }
}

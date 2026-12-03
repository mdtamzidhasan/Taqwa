<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        Permission::findOrCreate('dashboard.view', 'web');
        Permission::findOrCreate('user.update', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::findOrCreate('Administrator', 'web');
        $role->syncPermissions(['dashboard.view', 'user.update']);

        $admin = User::factory()->create();
        $admin->assignRole('Administrator');

        return $admin;
    }

    public function test_admin_can_reset_a_phone_only_members_password(): void
    {
        $admin = $this->admin();
        $member = User::factory()->create(['phone' => '01712345678', 'email' => null]);

        $response = $this->actingAs($admin)->post(route('admin.users.reset-password.store'), [
            'identifier' => '+8801712345678',
        ]);

        $response->assertSessionHas('temporaryPassword');

        $member->refresh();
        $this->assertTrue($member->must_change_password);
    }

    public function test_non_admin_cannot_reset_passwords(): void
    {
        $member = User::factory()->create();
        $target = User::factory()->create();

        $response = $this->actingAs($member)->post(route('admin.users.reset-password.store'), [
            'identifier' => $target->email,
        ]);

        $response->assertForbidden();
    }
}

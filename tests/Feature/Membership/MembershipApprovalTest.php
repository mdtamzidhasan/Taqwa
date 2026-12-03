<?php

namespace Tests\Feature\Membership;

use App\Enums\MemberApplicationStatus;
use App\Models\MemberApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MembershipApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function reviewer(): User
    {
        Role::findOrCreate('Administrator', 'web');
        Permission::findOrCreate('dashboard.view', 'web');
        Permission::findOrCreate('member-application.approve', 'web');
        Permission::findOrCreate('member-application.reject', 'web');
        Permission::findOrCreate('member-application.review', 'web');
        Permission::findOrCreate('member-application.view', 'web');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $role = Role::findByName('Administrator', 'web');
        $role->syncPermissions([
            'dashboard.view',
            'member-application.approve',
            'member-application.reject',
            'member-application.review',
            'member-application.view',
        ]);

        $user = User::factory()->create();
        $user->assignRole('Administrator');

        return $user;
    }

    public function test_unauthorized_user_cannot_review_applications(): void
    {
        $plainMember = User::factory()->create();
        $application = MemberApplication::factory()->create();

        $response = $this->actingAs($plainMember)->get(route('admin.member-applications.show', $application));

        $response->assertForbidden();
    }

    public function test_guest_cannot_access_admin_applications(): void
    {
        $application = MemberApplication::factory()->create();

        $response = $this->get(route('admin.member-applications.show', $application));

        $response->assertRedirect(route('login'));
    }

    public function test_successful_approval_creates_user_and_profile(): void
    {
        Notification::fake();

        Role::findOrCreate('Member', 'web');
        $reviewer = $this->reviewer();

        $application = MemberApplication::factory()->create([
            'phone' => '01712345678',
            'email' => 'newmember@example.com',
            'status' => MemberApplicationStatus::Pending,
        ]);

        $response = $this->actingAs($reviewer)->post(route('admin.member-applications.approve', $application));

        $response->assertRedirect(route('admin.member-applications.show', $application));

        $application->refresh();

        $this->assertSame(MemberApplicationStatus::Approved, $application->status);
        $this->assertNotNull($application->created_user_id);
        $this->assertNull($application->getRawOriginal('password'));

        $user = User::find($application->created_user_id);
        $this->assertNotNull($user);
        $this->assertNotNull($user->member_code);
        $this->assertStringStartsWith('TWF-', $user->member_code);
        $this->assertSame('01712345678', $user->phone);
        $this->assertNotNull($user->memberProfile);
    }

    public function test_approved_member_is_assigned_the_member_role(): void
    {
        Notification::fake();

        Role::findOrCreate('Member', 'web');
        $reviewer = $this->reviewer();

        $application = MemberApplication::factory()->create(['status' => MemberApplicationStatus::Pending]);

        $this->actingAs($reviewer)->post(route('admin.member-applications.approve', $application));

        $user = User::find($application->fresh()->created_user_id);

        $this->assertTrue($user->hasRole('Member'));
    }

    public function test_duplicate_approval_attempt_is_rejected(): void
    {
        Notification::fake();

        Role::findOrCreate('Member', 'web');
        $reviewer = $this->reviewer();

        $application = MemberApplication::factory()->create(['status' => MemberApplicationStatus::Pending]);

        $this->actingAs($reviewer)->post(route('admin.member-applications.approve', $application));
        $usersAfterFirstApproval = User::count();

        $response = $this->actingAs($reviewer)->post(route('admin.member-applications.approve', $application->fresh()));

        $response->assertForbidden();
        $this->assertSame($usersAfterFirstApproval, User::count());
    }

    public function test_rejection_requires_a_reason(): void
    {
        $reviewer = $this->reviewer();
        $application = MemberApplication::factory()->create(['status' => MemberApplicationStatus::Pending]);

        $response = $this->actingAs($reviewer)->post(route('admin.member-applications.reject', $application), []);

        $response->assertSessionHasErrors('rejection_reason');
    }

    public function test_successful_rejection(): void
    {
        $reviewer = $this->reviewer();
        $application = MemberApplication::factory()->create(['status' => MemberApplicationStatus::Pending]);

        $response = $this->actingAs($reviewer)->post(route('admin.member-applications.reject', $application), [
            'rejection_reason' => 'Incomplete information provided.',
        ]);

        $response->assertRedirect(route('admin.member-applications.show', $application));

        $application->refresh();

        $this->assertSame(MemberApplicationStatus::Rejected, $application->status);
        $this->assertSame('Incomplete information provided.', $application->rejection_reason);
        $this->assertNull($application->created_user_id);
        $this->assertSame(0, User::whereNotNull('member_code')->count());
    }
}

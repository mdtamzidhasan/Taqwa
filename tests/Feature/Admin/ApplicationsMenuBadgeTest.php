<?php

namespace Tests\Feature\Admin;

use App\Enums\MemberApplicationStatus;
use App\Models\MemberApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ApplicationsMenuBadgeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(string ...$permissions): User
    {
        $admin = User::factory()->create(['preferred_locale' => 'en']);
        foreach (['dashboard.view', ...$permissions] as $name) {
            Permission::findOrCreate($name, 'web');
            $admin->givePermissionTo($name);
        }

        return $admin;
    }

    public function test_menu_counts_only_applications_waiting_for_a_decision(): void
    {
        config(['app.locale' => 'en']);
        $this->actingAs($this->admin('member-application.view'));
        $this->get(route('admin.member-applications.index'))->assertOk()->assertDontSee('adm-nav-badge');

        MemberApplication::factory()->count(2)->create(['status' => MemberApplicationStatus::Pending]);
        MemberApplication::factory()->create(['status' => MemberApplicationStatus::UnderReview]);
        MemberApplication::factory()->create(['status' => MemberApplicationStatus::Approved]);
        MemberApplication::factory()->create(['status' => MemberApplicationStatus::Rejected]);

        $this->get(route('admin.member-applications.index'))->assertOk()->assertSee('3 waiting for review');
    }

    public function test_badge_is_hidden_from_admins_who_cannot_see_applications(): void
    {
        MemberApplication::factory()->create();

        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()->assertDontSee('adm-nav-badge');
    }
}

<?php

namespace Tests\Feature\Membership;

use App\Http\Requests\StoreMemberDonationRequest;
use App\Models\AuditLog;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\MemberApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContributionStartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'en', 'launch.contributions_start_at' => '2027-01-01']);
        $this->travelTo('2027-10-15 10:00:00');
        Notification::fake();
    }

    private function admin(): User
    {
        $admin = User::factory()->create();
        foreach (['dashboard.view', 'member-application.view', 'member-application.approve', 'user.view', 'user.update'] as $name) {
            Permission::findOrCreate($name, 'web');
            $admin->givePermissionTo($name);
        }
        Role::findOrCreate('Member', 'web');

        return $admin;
    }

    private function months(User $user): array
    {
        return StoreMemberDonationRequest::selectableMonths($user->fresh())->keys()->all();
    }

    public function test_approval_defaults_to_the_current_month_and_accepts_another(): void
    {
        $this->actingAs($this->admin());
        [$first, $second] = MemberApplication::factory()->count(2)->create(['occupation' => null, 'present_address' => null, 'permanent_address' => null, 'reason_for_joining' => null])->all();

        $this->get(route('admin.member-applications.show', $first))->assertOk()
            ->assertSeeInOrder(['name="contribution_start_month"', 'value="10"', 'selected', 'October', 'value="11"'], false)
            ->assertSeeInOrder(['name="contribution_start_year"', 'value="2027"', 'selected', '2027', 'value="2028"'], false);
        $this->post(route('admin.member-applications.approve', $first))->assertSessionHasNoErrors();
        $this->assertSame(['2027-10'], $this->months($first->fresh()->createdUser));

        $this->post(route('admin.member-applications.approve', $second), ['contribution_start_month' => 13, 'contribution_start_year' => 2027])
            ->assertSessionHasErrors('contribution_start_month');
        $this->post(route('admin.member-applications.approve', $second), ['contribution_start_month' => 8, 'contribution_start_year' => 2027])
            ->assertSessionHasNoErrors();
        $this->assertSame(['2027-10', '2027-09', '2027-08'], $this->months($second->fresh()->createdUser));
    }

    public function test_admin_can_change_the_start_month_even_to_before_the_launch(): void
    {
        $member = User::factory()->create(['approved_at' => '2027-09-10']);
        $payload = ['name' => $member->name, 'phone' => $member->phone, 'email' => $member->email, 'status' => 'active', 'preferred_locale' => 'en'];
        $this->actingAs($this->admin());
        $this->get(route('admin.users.edit', $member))->assertOk()->assertSee('Payment start month');

        $this->put(route('admin.users.update', $member), $payload + ['contribution_start_month' => 9, 'contribution_start_year' => 2027])->assertSessionHasNoErrors();
        $this->assertNull($member->fresh()->contribution_starts_on);

        $this->put(route('admin.users.update', $member), $payload + ['contribution_start_month' => 11, 'contribution_start_year' => 2026])->assertSessionHasNoErrors();
        $this->assertCount(12, $this->months($member));
        $this->assertSame('2026-11', array_slice($this->months($member), -1)[0]);
        $this->assertArrayHasKey('contribution_starts_on', AuditLog::where('action', 'user.updated')->latest('id')->first()->new_values);
        $this->get(route('admin.users.show', $member))->assertSee('November 2026');
    }

    public function test_dashboard_keeps_every_unpaid_month_since_the_start_but_drops_old_paid_ones(): void
    {
        $member = User::factory()->create(['contribution_starts_on' => '2027-01-01']);
        Donation::factory()->paid()->for($member)->create(['donation_month' => 2, 'donation_year' => 2027]);
        Donation::factory()->paid()->for($member)->create(['donation_month' => 9, 'donation_year' => 2027]);

        $this->actingAs($member)->get(route('dashboard'))->assertOk()->assertViewHas('monthlyStatus', function (array $months) {
            $states = collect($months)->pluck('state', 'key');

            return $states->count() === 9 && $states['2027-01'] === 'missed' && ! $states->has('2027-02')
                && $states['2027-09'] === 'paid' && $states['2027-10'] === 'due';
        });
    }

    public function test_future_start_month_shows_no_dues_but_can_be_paid_early(): void
    {
        $this->travelTo('2027-10-05 10:00:00');
        $member = User::factory()->create(['contribution_starts_on' => '2027-12-01']);

        DonationCategory::factory()->create();

        $this->assertSame(['2027-12'], $this->months($member));
        $this->actingAs($member)->get(route('dashboard'))->assertOk()
            ->assertViewHas('monthlyStatus', [])->assertViewHas('showDonationReminder', false);
        $this->get(route('dashboard.donate'))->assertOk()->assertSeeInOrder(['name="donation_month"', 'value="2027-12"', 'selected'], false);
    }
}

<?php

namespace Tests\Feature\Membership;

use App\Enums\MemberType;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\MemberApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MemberTypeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'en', 'launch.contributions_start_at' => '2027-01-01']);
        $this->travelTo('2027-06-05 10:00:00');
        Notification::fake();
        Role::findOrCreate('Member', 'web');
    }

    private function admin(): User
    {
        $admin = User::factory()->general()->create();
        foreach (['dashboard.view', 'member-application.view', 'member-application.approve', 'user.view', 'user.update', 'payment.record', 'donation.view'] as $name) {
            Permission::findOrCreate($name, 'web');
            $admin->givePermissionTo($name);
        }

        return $admin;
    }

    public function test_general_member_has_no_monthly_dues_and_donates_without_a_month(): void
    {
        $member = User::factory()->general()->create(['approved_at' => '2027-02-01', 'member_code' => 'TWF-1']);
        $category = DonationCategory::factory()->create();

        $this->actingAs($member)->get(route('dashboard'))->assertOk()
            ->assertViewHas('monthlyStatus', [])->assertViewHas('showDonationReminder', false)
            ->assertSee('General member')->assertDontSee('Monthly contribution');
        $this->get(route('dashboard.donate'))->assertOk()->assertDontSee('name="donation_month"', false);

        $this->post(route('dashboard.donate.store'), ['donation_category_id' => $category->id, 'amount' => 500])->assertSessionHasNoErrors();
        $donation = Donation::sole();
        $this->assertSame('paid', $donation->status->value);
        $this->assertNull($donation->donation_month);
    }

    public function test_monthly_donor_must_choose_a_month(): void
    {
        $member = User::factory()->create(['approved_at' => '2027-05-01']);
        $category = DonationCategory::factory()->create();

        $this->actingAs($member)->get(route('dashboard'))->assertViewHas('monthlyStatus', fn ($months) => count($months) === 2)->assertViewHas('showDonationReminder', true);
        $this->post(route('dashboard.donate.store'), ['donation_category_id' => $category->id, 'amount' => 500])->assertSessionHasErrors('donation_month');
    }

    public function test_admin_selects_the_type_when_approving(): void
    {
        $this->actingAs($this->admin());
        [$a, $b, $c] = MemberApplication::factory()->count(3)->create(['preferred_contribution_amount' => 500])->all();
        $c->update(['preferred_contribution_amount' => null]);

        $this->get(route('admin.member-applications.show', $a))->assertOk()->assertSee('General member')->assertSee('Monthly donor');
        $this->post(route('admin.member-applications.approve', $a), ['member_type' => 'gold'])->assertSessionHasErrors('member_type');
        $this->post(route('admin.member-applications.approve', $a), ['member_type' => 'general', 'contribution_start_month' => 3, 'contribution_start_year' => 2027]);
        $this->post(route('admin.member-applications.approve', $b), ['member_type' => 'monthly', 'contribution_start_month' => 3, 'contribution_start_year' => 2027]);
        $this->post(route('admin.member-applications.approve', $c));

        $this->assertSame(MemberType::General, $a->fresh()->createdUser->member_type);
        $this->assertNull($a->fresh()->createdUser->contribution_starts_on);
        $this->assertSame(MemberType::Monthly, $b->fresh()->createdUser->member_type);
        $this->assertSame('2027-03', $b->fresh()->createdUser->contributionStartMonth()->format('Y-m'));
        $this->assertSame(MemberType::General, $c->fresh()->createdUser->member_type);
    }

    public function test_changing_to_monthly_starts_now_and_never_creates_past_dues(): void
    {
        $member = User::factory()->general()->create(['name' => 'Karim Mia', 'approved_at' => '2027-01-10']);
        $payload = ['name' => $member->name, 'phone' => $member->phone, 'email' => $member->email, 'status' => 'active', 'preferred_locale' => 'en'];
        $this->actingAs($this->admin());

        $this->get(route('admin.users.edit', $member))->assertOk()->assertSee('Member type');
        $this->put(route('admin.users.update', $member), $payload)->assertSessionHasNoErrors();
        $this->assertSame(MemberType::General, $member->fresh()->member_type);

        $this->put(route('admin.users.update', $member), $payload + ['member_type' => 'monthly'])->assertSessionHasNoErrors();
        $this->assertTrue($member->fresh()->isMonthlyDonor());
        $this->assertSame('2027-06', $member->fresh()->contributionStartMonth()->format('Y-m'));

        $this->get(route('admin.users.index', ['type' => 'monthly']))->assertSee('Karim Mia');
        $this->get(route('admin.users.index', ['type' => 'general']))->assertDontSee('Karim Mia');
    }

    public function test_admin_records_a_payment_for_a_general_member_without_a_month(): void
    {
        $member = User::factory()->general()->create();
        $category = DonationCategory::factory()->create();
        $this->actingAs($this->admin());

        $this->get(route('admin.manual-payments.create', ['user' => $member->id]))->assertOk()->assertDontSee('name="donation_month"', false);
        $this->post(route('admin.manual-payments.store'), [
            'submission_token' => (string) Str::uuid(), 'user_id' => $member->id, 'donation_category_id' => $category->id,
            'amount' => '300', 'payment_method' => 'cash', 'paid_on' => '2027-06-05',
        ])->assertSessionHasNoErrors();
        $this->assertNull(Donation::sole()->donation_month);
    }
}

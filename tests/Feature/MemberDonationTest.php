<?php

namespace Tests\Feature;

use App\Enums\DonationSource;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\MemberProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class MemberDonationTest extends TestCase
{
    use RefreshDatabase;

    protected function category(array $overrides = []): DonationCategory
    {
        return DonationCategory::factory()->create(array_merge([
            'is_active' => true,
            'accepts_public_donations' => true,
            'minimum_amount' => 100,
        ], $overrides));
    }

    protected function admin(): User
    {
        Permission::findOrCreate('dashboard.view', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = User::factory()->create();
        $admin->givePermissionTo('dashboard.view');

        return $admin;
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('dashboard.donate'))->assertRedirect(route('login'));
        $this->get(route('admin.donate'))->assertRedirect(route('login'));
    }

    public function test_member_page_asks_only_for_donation_details(): void
    {
        $this->category();
        $user = User::factory()->create(['name' => 'Rahim Uddin']);

        $this->actingAs($user)
            ->get(route('dashboard.donate'))
            ->assertOk()
            ->assertSee('Rahim Uddin')
            ->assertSee('name="amount"', false)
            ->assertSee('name="donation_category_id"', false)
            ->assertDontSee('name="donor_name"', false)
            ->assertDontSee('name="donor_phone"', false)
            ->assertDontSee('name="donor_email"', false)
            ->assertDontSee('name="donor_address"', false);
    }

    public function test_suggested_amounts_are_the_same_for_every_fund(): void
    {
        $this->category(['suggested_amounts' => [500, 1000, 2000, 5000]]);

        $this->actingAs(User::factory()->create())->get(route('dashboard.donate'))->assertOk()
            ->assertViewHas('suggestedAmounts', [200, 300, 500, 1000]);
    }

    public function test_member_donation_uses_account_details(): void
    {
        $category = $this->category();
        $user = User::factory()->create(['name' => 'Rahim Uddin', 'phone' => '01712345678', 'email' => 'rahim@example.com']);
        MemberProfile::factory()->for($user)->create(['present_address' => 'Mirpur, Dhaka']);

        $this->actingAs($user)
            ->post(route('dashboard.donate.store'), [
                'donation_category_id' => $category->id, 'donation_month' => now()->format('Y-m'),
                'amount' => 500,
                'donor_message' => 'For the orphans',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('dashboard.donate'))
            ->assertSessionHas('donation');

        $donation = Donation::sole();
        $this->assertSame($user->id, $donation->user_id);
        $this->assertSame(DonationSource::Member, $donation->source);
        $this->assertSame('Rahim Uddin', $donation->donor_name);
        $this->assertSame('01712345678', $donation->donor_phone);
        $this->assertSame('rahim@example.com', $donation->donor_email);
        $this->assertSame('Mirpur, Dhaka', $donation->donor_address);
        $this->assertSame('For the orphans', $donation->donor_message);
        $this->assertSame(DonationStatus::Paid, $donation->status);
    }

    public function test_donor_details_in_the_request_are_ignored(): void
    {
        $category = $this->category();
        $user = User::factory()->create(['name' => 'Rahim Uddin']);

        $this->actingAs($user)->post(route('dashboard.donate.store'), [
            'donation_category_id' => $category->id, 'donation_month' => now()->format('Y-m'),
            'amount' => 500,
            'donor_name' => 'Someone Else',
            'donor_phone' => '01800000000',
        ]);

        $donation = Donation::sole();
        $this->assertSame('Rahim Uddin', $donation->donor_name);
        $this->assertSame($user->phone, $donation->donor_phone);
    }

    public function test_amount_below_fund_minimum_is_rejected(): void
    {
        $category = $this->category(['minimum_amount' => 200]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('dashboard.donate.store'), ['donation_category_id' => $category->id, 'donation_month' => now()->format('Y-m'), 'amount' => 50])
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('donations', 0);
    }

    public function test_admin_has_its_own_donate_page_in_the_admin_dashboard(): void
    {
        $category = $this->category();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.donate'))
            ->assertOk()
            ->assertSee(route('admin.donate.store'))
            ->assertDontSee('name="donor_phone"', false);

        $this->actingAs($admin)
            ->post(route('admin.donate.store'), ['donation_category_id' => $category->id, 'donation_month' => now()->format('Y-m'), 'amount' => 1000])
            ->assertRedirect(route('admin.donate'));

        $this->assertSame($admin->id, Donation::sole()->user_id);
    }

    public function test_non_admin_cannot_open_the_admin_donate_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.donate'))
            ->assertForbidden();
    }

    public function test_donate_page_shows_only_the_users_last_donation(): void
    {
        $category = $this->category();
        $user = User::factory()->create();
        $other = User::factory()->create();

        foreach ([$user, $user, $other] as $owner) {
            $this->actingAs($owner)->post(route('dashboard.donate.store'), [
                'donation_category_id' => $category->id, 'donation_month' => now()->format('Y-m'), 'amount' => 300,
            ]);
            $this->travel(1)->minutes();
        }

        [$older, $latest] = Donation::where('user_id', $user->id)->oldest('id')->get()->all();
        $theirs = Donation::where('user_id', $other->id)->sole();

        // Drop the "thank you" flash left in the shared test session by the last POST.
        $this->flushSession();

        $this->actingAs($user)
            ->get(route('dashboard.donate'))
            ->assertSee($latest->donation_number)
            ->assertDontSee($older->donation_number)
            ->assertDontSee($theirs->donation_number)
            ->assertSee(route('dashboard.donations'));
    }

    public function test_public_donate_page_still_asks_for_donor_details(): void
    {
        $this->category();

        $this->get(route('donations.create'))
            ->assertOk()
            ->assertSee('name="donor_name"', false)
            ->assertSee('name="donor_phone"', false);
    }
}

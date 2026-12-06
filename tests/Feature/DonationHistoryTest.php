<?php

namespace Tests\Feature;

use App\Models\Donation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DonationHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function adminWithPermissions(array $names): User
    {
        foreach ($names as $name) {
            Permission::findOrCreate($name, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = User::factory()->create();
        $admin->givePermissionTo($names);

        return $admin;
    }

    // ---- Member: own history -------------------------------------------------

    public function test_member_sees_their_full_history_and_nobody_elses(): void
    {
        $user = User::factory()->create();
        $mine = Donation::factory()->count(3)->paid()->for($user)->create(['amount' => 500]);
        $theirs = Donation::factory()->for(User::factory())->create();

        $response = $this->actingAs($user)->get(route('dashboard.donations'))->assertOk();

        foreach ($mine as $donation) {
            $response->assertSee($donation->donation_number);
        }
        $response->assertDontSee($theirs->donation_number)
            ->assertSee('৳1,500'); // total paid
    }

    public function test_guests_cannot_see_donation_history(): void
    {
        $this->get(route('dashboard.donations'))->assertRedirect(route('login'));
        $this->get(route('admin.donations.index'))->assertRedirect(route('login'));
    }

    // ---- Admin: everyone's history -------------------------------------------

    public function test_admin_without_donation_view_permission_is_forbidden(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view']);

        $this->actingAs($admin)->get(route('admin.donations.index'))->assertForbidden();
    }

    public function test_admin_sees_donations_of_all_users_and_guests(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'donation.view']);
        $memberDonation = Donation::factory()->for(User::factory()->create(['name' => 'Rahim Uddin']))->create();
        $guestDonation = Donation::factory()->create(['donor_name' => 'Guest Donor']);

        $this->actingAs($admin)
            ->get(route('admin.donations.index'))
            ->assertOk()
            ->assertSee($memberDonation->donation_number)
            ->assertSee('Rahim Uddin')
            ->assertSee($guestDonation->donation_number)
            ->assertSee('Guest Donor');
    }

    public function test_admin_can_filter_by_name(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'donation.view']);
        $byAccountName = Donation::factory()->for(User::factory()->create(['name' => 'Karim Mia']))->create(['donor_name' => 'K. Mia']);
        $byDonorName = Donation::factory()->create(['donor_name' => 'Abdul Karim']);
        $other = Donation::factory()->create(['donor_name' => 'Salma Begum']);

        $this->actingAs($admin)
            ->get(route('admin.donations.index', ['name' => 'karim']))
            ->assertSee($byAccountName->donation_number)
            ->assertSee($byDonorName->donation_number)
            ->assertDontSee($other->donation_number);
    }

    public function test_admin_can_filter_by_month(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'donation.view']);
        $march = Donation::factory()->create(['created_at' => '2026-03-15 10:00:00']);
        $marchEnd = Donation::factory()->create(['created_at' => '2026-03-31 23:30:00']);
        $april = Donation::factory()->create(['created_at' => '2026-04-01 00:10:00']);

        $this->actingAs($admin)
            ->get(route('admin.donations.index', ['month' => '2026-03']))
            ->assertSee($march->donation_number)
            ->assertSee($marchEnd->donation_number)
            ->assertDontSee($april->donation_number);
    }

    public function test_admin_can_filter_by_amount_range(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'donation.view']);
        $small = Donation::factory()->create(['amount' => 100]);
        $medium = Donation::factory()->create(['amount' => 1000]);
        $large = Donation::factory()->create(['amount' => 10000]);

        $this->actingAs($admin)
            ->get(route('admin.donations.index', ['min_amount' => 500, 'max_amount' => 5000]))
            ->assertSee($medium->donation_number)
            ->assertDontSee($small->donation_number)
            ->assertDontSee($large->donation_number);
    }

    public function test_filters_combine_and_totals_follow_the_filter(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'donation.view']);
        Donation::factory()->paid()->create(['donor_name' => 'Karim', 'amount' => 700, 'created_at' => '2026-03-10']);
        Donation::factory()->paid()->create(['donor_name' => 'Karim', 'amount' => 900, 'created_at' => '2026-03-20']);
        Donation::factory()->paid()->create(['donor_name' => 'Karim', 'amount' => 800, 'created_at' => '2026-05-01']);
        Donation::factory()->paid()->create(['donor_name' => 'Salma', 'amount' => 600, 'created_at' => '2026-03-05']);

        $this->actingAs($admin)
            ->get(route('admin.donations.index', ['name' => 'Karim', 'month' => '2026-03']))
            ->assertViewHas('totalCount', 2)
            ->assertSee('৳1,600');
    }

    public function test_invalid_month_is_rejected(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'donation.view']);

        $this->actingAs($admin)
            ->get(route('admin.donations.index', ['month' => 'March']))
            ->assertSessionHasErrors('month');
    }
}

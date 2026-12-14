<?php

namespace Tests\Feature;

use App\Enums\DonationStatus;
use App\Enums\PaymentTransactionStatus;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DonationReceiptTest extends TestCase
{
    use RefreshDatabase;

    /**
     * These tests assert English page text; the app's default locale is Bangla.
     * (A session locale would be lost by flushSession(), so set the default.)
     */
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'en']);
    }

    /**
     * Donate through the member page so the real flow runs: the stub gateway
     * settles immediately, marks the donation paid and issues a receipt.
     */
    protected function paidDonationFor(User $user): Donation
    {
        $category = DonationCategory::factory()->create(['is_active' => true, 'accepts_public_donations' => true, 'minimum_amount' => 10]);

        $this->actingAs($user)->post(route('dashboard.donate.store'), [
            'donation_category_id' => $category->id, 'donation_month' => now()->format('Y-m'),
            'amount' => 750,
        ]);
        $this->flushSession();

        return Donation::where('user_id', $user->id)->latest('id')->firstOrFail();
    }

    protected function failedDonationFor(User $user): Donation
    {
        $donation = Donation::factory()->for($user)->create(['status' => DonationStatus::Failed]);
        PaymentTransaction::factory()->create([
            'donation_id' => $donation->id,
            'status' => PaymentTransactionStatus::Failed,
            'failure_message' => 'Insufficient balance',
        ]);

        return $donation;
    }

    protected function admin(array $permissions = ['dashboard.view', 'donation.view']): User
    {
        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = User::factory()->create();
        $admin->givePermissionTo($permissions);

        return $admin;
    }

    // ---- Member -------------------------------------------------------------

    public function test_member_sees_receipt_for_their_paid_donation_inside_the_dashboard(): void
    {
        $user = User::factory()->create(['name' => 'Rahim Uddin']);
        $donation = $this->paidDonationFor($user);

        $this->assertSame(DonationStatus::Paid, $donation->status);
        $this->assertNotNull($donation->receipt);

        $this->actingAs($user)
            ->get(route('dashboard.donations.show', $donation))
            ->assertOk()
            ->assertSee('Donation Receipt')
            ->assertSee($donation->receipt->receipt_number)
            ->assertSee($donation->donation_number)
            ->assertSee('Rahim Uddin')
            ->assertSee('window.print()', false)
            ->assertSee(route('dashboard.donations'));
    }

    public function test_history_and_donate_page_link_to_the_dashboard_receipt_not_the_public_page(): void
    {
        $user = User::factory()->create();
        $donation = $this->paidDonationFor($user);

        foreach (['dashboard.donations', 'dashboard.donate'] as $page) {
            $this->actingAs($user)->get(route($page))
                ->assertSee(route('dashboard.donations.show', $donation))
                ->assertDontSee('donate/outcome');
        }
    }

    public function test_member_cannot_open_someone_elses_donation(): void
    {
        $owner = User::factory()->create();
        $donation = $this->paidDonationFor($owner);

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard.donations.show', $donation))
            ->assertNotFound();
    }

    public function test_failed_donation_shows_reason_and_can_be_retried(): void
    {
        $user = User::factory()->create();
        $donation = $this->failedDonationFor($user);

        $this->actingAs($user)
            ->get(route('dashboard.donations.show', $donation))
            ->assertOk()
            ->assertSee('Insufficient balance')
            ->assertSee(route('dashboard.donations.retry', $donation))
            ->assertDontSee('Donation Receipt');

        $this->actingAs($user)
            ->post(route('dashboard.donations.retry', $donation))
            ->assertRedirect(route('dashboard.donations.show', $donation));

        // The stub gateway settles the retried payment immediately.
        $this->assertSame(DonationStatus::Paid, $donation->fresh()->status);
        $this->assertNotNull($donation->fresh()->receipt);
    }

    public function test_member_cannot_retry_someone_elses_donation(): void
    {
        $donation = $this->failedDonationFor(User::factory()->create());

        $this->actingAs(User::factory()->create())
            ->post(route('dashboard.donations.retry', $donation))
            ->assertNotFound();

        $this->assertSame(DonationStatus::Failed, $donation->fresh()->status);
    }

    // ---- Admin --------------------------------------------------------------

    public function test_admin_sees_full_donation_details_and_receipt_in_the_admin_dashboard(): void
    {
        $donor = User::factory()->create(['name' => 'Karim Mia']);
        $donation = $this->paidDonationFor($donor);
        $transaction = $donation->paymentTransactions()->sole();

        // Without user.view the link to the member's profile is hidden.
        $this->actingAs($this->admin())
            ->get(route('admin.donations.show', $donation))
            ->assertOk()
            ->assertDontSee(route('admin.users.show', $donor));

        $this->actingAs($this->admin(['dashboard.view', 'donation.view', 'user.view']))
            ->get(route('admin.donations.show', $donation))
            ->assertOk()
            ->assertSee('Karim Mia')
            ->assertSee($transaction->merchant_invoice_number)
            ->assertSee($donation->receipt->receipt_number)
            ->assertSee('Donation Receipt')
            ->assertSee(route('admin.users.show', $donor));
    }

    public function test_admin_sees_failed_payment_attempts(): void
    {
        $donation = $this->failedDonationFor(User::factory()->create());

        $this->actingAs($this->admin())
            ->get(route('admin.donations.show', $donation))
            ->assertOk()
            ->assertSee('Insufficient balance')
            ->assertSee('A receipt is issued once the payment is completed.');
    }

    public function test_admin_history_links_to_the_admin_details_page(): void
    {
        $donation = $this->paidDonationFor(User::factory()->create());

        $this->actingAs($this->admin())
            ->get(route('admin.donations.index'))
            ->assertSee(route('admin.donations.show', $donation))
            ->assertDontSee('donate/outcome');
    }

    public function test_admin_without_donation_view_cannot_open_details(): void
    {
        $donation = $this->paidDonationFor(User::factory()->create());

        $this->actingAs($this->admin(['dashboard.view']))
            ->get(route('admin.donations.show', $donation))
            ->assertForbidden();
    }

    public function test_public_guest_receipt_link_still_works(): void
    {
        $donation = $this->paidDonationFor(User::factory()->create());
        auth()->logout();

        $this->get(\URL::signedRoute('donations.outcome', $donation))->assertOk();
    }
}

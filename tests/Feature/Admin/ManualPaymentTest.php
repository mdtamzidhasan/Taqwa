<?php

namespace Tests\Feature\Admin;

use App\Enums\DonationSource;
use App\Enums\DonationStatus;
use App\Enums\PaymentGateway;
use App\Models\AuditLog;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\User;
use App\Notifications\DonationReceiptReady;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ManualPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'en', 'launch.contributions_start_at' => '2026-01-01']);
        $this->travelTo('2027-03-15 10:00:00');
        Notification::fake();
    }

    private function admin(array $permissions = ['payment.record', 'donation.view']): User
    {
        $admin = User::factory()->create(['name' => 'Office Admin']);
        foreach (['dashboard.view', ...$permissions] as $name) {
            Permission::findOrCreate($name, 'web');
            $admin->givePermissionTo($name);
        }

        return $admin;
    }

    private function member(): User
    {
        return User::factory()->create(['name' => 'Karim Mia', 'approved_at' => '2026-06-01']);
    }

    private function payload(User $member, array $overrides = []): array
    {
        return array_merge([
            'submission_token' => (string) Str::uuid(),
            'user_id' => $member->id,
            'donation_category_id' => DonationCategory::factory()->create()->id,
            'donation_month' => '2027-02',
            'amount' => '750',
            'payment_method' => 'bank_transfer',
            'paid_on' => '2027-03-10',
            'reference' => 'BANK-778',
            'note' => 'Received at the office',
        ], $overrides);
    }

    public function test_recorded_payment_is_paid_audited_and_visible_to_the_member(): void
    {
        $admin = $this->admin();
        $member = $this->member();

        $response = $this->actingAs($admin)->post(route('admin.manual-payments.store'), $this->payload($member));

        $donation = Donation::sole();
        $response->assertRedirect(route('admin.donations.show', $donation));
        $this->assertSame($member->id, $donation->user_id);
        $this->assertSame(DonationSource::Admin, $donation->source);
        $this->assertSame(DonationStatus::Paid, $donation->status);
        $this->assertSame('2027-03-10', $donation->paid_at->toDateString());
        $this->assertSame(PaymentGateway::Manual, $donation->paymentTransactions()->sole()->gateway);
        $this->assertSame($admin->id, $donation->receipt->generated_by);
        $this->assertTrue($member->hasPaidDonationForMonth(now()->subMonth()));
        $this->assertSame($admin->id, AuditLog::where('action', 'donation.manual_payment_recorded')->sole()->user_id);
        Notification::assertSentOnDemand(DonationReceiptReady::class);

        $this->get(route('admin.donations.show', $donation))->assertOk()
            ->assertSee('Office Admin')->assertSee('Bank transfer')->assertSee('BANK-778');

        $this->actingAs($member)->get(route('dashboard.donations'))->assertOk()
            ->assertSee($donation->donation_number)->assertSee('Recorded by admin')->assertSee('৳750');
        $this->get(route('dashboard.donations.show', $donation))->assertOk()
            ->assertSee('Bank transfer')->assertSee('BANK-778')->assertSee('Received at the office')
            ->assertSee($donation->receipt->receipt_number);
        $this->get(route('dashboard.donations.statement'))->assertOk()->assertSee($donation->receipt->receipt_number);

        $this->actingAs($this->member())->get(route('dashboard.donations.show', $donation))->assertNotFound();
    }

    public function test_permission_is_required(): void
    {
        $admin = $this->admin(['donation.view', 'user.view']);
        $member = $this->member();

        $this->actingAs($admin)->get(route('admin.manual-payments.create'))->assertForbidden();
        $this->post(route('admin.manual-payments.store'), $this->payload($member))->assertForbidden();
        $this->get(route('admin.users.show', $member))->assertOk()->assertDontSee('Record payment');
        $this->actingAs($member)->post(route('admin.manual-payments.store'), $this->payload($member))->assertForbidden();
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_submitting_the_same_form_twice_records_one_payment(): void
    {
        $member = $this->member();
        $payload = $this->payload($member);
        $this->actingAs($this->admin());

        $this->post(route('admin.manual-payments.store'), $payload);
        $this->post(route('admin.manual-payments.store'), $payload)->assertSessionHas('status', fn ($status) => str_contains($status, 'already recorded'));
        $this->assertDatabaseCount('donations', 1);

        $this->post(route('admin.manual-payments.store'), ['donation_month' => '2027-03'] + $payload);
        $this->assertDatabaseCount('donations', 2);
    }

    public function test_invalid_input_is_rejected(): void
    {
        $member = $this->member();
        $deleted = $this->member();
        $deleted->delete();
        $this->actingAs($this->admin());

        foreach ([
            'amount' => '0', 'paid_on' => '2027-03-16', 'donation_month' => '2027-04',
            'payment_method' => 'gold', 'user_id' => $deleted->id, 'submission_token' => 'x',
        ] as $field => $value) {
            $this->post(route('admin.manual-payments.store'), $this->payload($member, [$field => $value]))->assertSessionHasErrors($field);
        }
        $this->post(route('admin.manual-payments.store'), $this->payload($member, ['user_id' => ['x']]))->assertSessionHasErrors('user_id');
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_admin_can_find_a_member_and_open_the_form(): void
    {
        $member = $this->member();
        $this->actingAs($this->admin());

        $this->get(route('admin.manual-payments.create', ['search' => 'Karim']))->assertOk()
            ->assertSee(route('admin.manual-payments.create', ['user' => $member->id]));
        $this->get(route('admin.manual-payments.create', ['user' => $member->id]))->assertOk()
            ->assertSee('Karim Mia')->assertSee('February 2027')->assertSee('Save payment');
        $this->withSession(['locale' => 'bn'])->get(route('admin.manual-payments.create', ['user' => $member->id]))
            ->assertOk()->assertSee('পেমেন্ট সংরক্ষণ করুন');
    }

    public function test_cancelled_payment_stops_counting_and_member_sees_the_reason(): void
    {
        $admin = $this->admin();
        $member = $this->member();
        $this->actingAs($admin)->post(route('admin.manual-payments.store'), $this->payload($member));
        $donation = Donation::sole();
        $this->get(route('admin.donations.show', $donation))->assertSee('Cancel payment');

        $this->post(route('admin.manual-payments.cancel', $donation))->assertSessionHasErrors('cancellation_reason');
        $this->assertSame(DonationStatus::Paid, $donation->fresh()->status);

        $this->post(route('admin.manual-payments.cancel', $donation), ['cancellation_reason' => 'Wrong amount entered'])
            ->assertRedirect(route('admin.donations.show', $donation));
        $this->post(route('admin.manual-payments.cancel', $donation), ['cancellation_reason' => 'Second try']);

        $donation->refresh();
        $this->assertSame(DonationStatus::Cancelled, $donation->status);
        $this->assertSame('Wrong amount entered', $donation->metadata['cancellation']['reason']);
        $this->assertSame('Received at the office', $donation->metadata['note']);
        $this->assertSame([], $member->paidDonationMonths());
        $this->assertSame(1, AuditLog::where('action', 'donation.manual_payment_cancelled')->count());
        $this->get(route('admin.donations.show', $donation))->assertOk()
            ->assertSee('Wrong amount entered')->assertDontSee('Cancel this payment?');

        $this->actingAs($member)->get(route('dashboard.donations'))->assertOk()
            ->assertSee($donation->donation_number)->assertSee('Cancelled');
        $this->get(route('dashboard.donations.show', $donation))->assertOk()
            ->assertSee('Wrong amount entered')->assertDontSee('Try again')->assertDontSee($donation->receipt->receipt_number);
        $this->get(route('dashboard.donations.statement'))->assertOk()->assertDontSee($donation->receipt->receipt_number);

        // Neither retry route may turn it into an online charge.
        $this->post(route('dashboard.donations.retry', $donation))->assertSessionHasErrors('donation');
        $this->get(URL::signedRoute('donations.outcome', $donation))->assertOk()->assertDontSee('Try again');
        $this->post(URL::signedRoute('donations.retry', $donation))->assertSessionHasErrors('donation');
        $this->assertSame(DonationStatus::Cancelled, $donation->fresh()->status);
        $this->assertSame(1, $donation->paymentTransactions()->count());
    }

    public function test_only_manual_payments_can_be_cancelled_and_only_with_permission(): void
    {
        $member = $this->member();
        $online = Donation::factory()->paid()->for($member)->create();
        $manual = Donation::factory()->paid()->for($member)->create(['source' => DonationSource::Admin, 'payment_method' => 'cash']);
        $reason = ['cancellation_reason' => 'Mistake'];

        $this->actingAs($this->admin())->post(route('admin.manual-payments.cancel', $online), $reason)->assertNotFound();
        $this->actingAs($this->admin(['donation.view']))->post(route('admin.manual-payments.cancel', $manual), $reason)->assertForbidden();
        $this->get(route('admin.donations.show', $manual))->assertOk()->assertDontSee('Cancel payment');

        $this->assertSame(DonationStatus::Paid, $online->fresh()->status);
        $this->assertSame(DonationStatus::Paid, $manual->fresh()->status);
    }
}

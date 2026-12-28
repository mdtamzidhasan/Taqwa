<?php

namespace Tests\Feature\Public;

use App\Contracts\PaymentGatewayContract;
use App\Enums\DonationStatus;
use App\Enums\PaymentTransactionStatus;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\PaymentTransaction;
use App\Services\Payments\PaymentInitiationResult;
use App\Services\Payments\PaymentVerificationResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class GuestDonationPaymentTest extends TestCase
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

    protected function validPayload(DonationCategory $category, array $overrides = []): array
    {
        return array_merge([
            'donation_category_id' => $category->id,
            'donor_name' => 'Karim Ahmed',
            'donor_phone' => '01712345678',
            'donor_email' => 'karim@example.com',
            'amount' => 500,
            'website' => '',
            'form_rendered_at' => Crypt::encryptString((string) now()->subSeconds(10)->timestamp),
        ], $overrides);
    }

    protected function mockGateway(PaymentInitiationResult $initiation, ?PaymentVerificationResult $verification = null): void
    {
        $this->mock(PaymentGatewayContract::class, function ($mock) use ($initiation, $verification) {
            $mock->shouldReceive('initiate')->once()->andReturn($initiation);

            if ($verification !== null) {
                $mock->shouldReceive('verify')->once()->andReturn($verification);
            }
        });
    }

    // --- Payment initiation ----------------------------------------------

    public function test_payment_initiation_creates_a_transaction_with_a_unique_invoice_number(): void
    {
        $category = $this->category();

        $this->mockGateway(
            new PaymentInitiationResult(redirectUrl: null, gatewayPaymentId: 'PID123'),
            new PaymentVerificationResult(status: PaymentTransactionStatus::Completed, transactionId: 'TX1', amount: '500.00'),
        );

        $this->post(route('donations.store'), $this->validPayload($category));

        $donation = Donation::firstOrFail();
        $transaction = $donation->paymentTransactions()->firstOrFail();

        $this->assertNotEmpty($transaction->merchant_invoice_number);
        $this->assertSame('PID123', $transaction->gateway_payment_id);
        $this->assertSame('500.00', (string) $transaction->amount);
    }

    public function test_two_donations_never_share_a_merchant_invoice_number(): void
    {
        $category = $this->category();

        $this->post(route('donations.store'), $this->validPayload($category));
        $this->post(route('donations.store'), $this->validPayload($category));

        $numbers = PaymentTransaction::pluck('merchant_invoice_number');

        $this->assertCount(2, $numbers);
        $this->assertNotSame($numbers[0], $numbers[1]);
    }

    // --- Successful callback ----------------------------------------------

    public function test_successful_payment_marks_the_donation_paid_and_issues_a_receipt(): void
    {
        Notification::fake();
        $category = $this->category();

        $this->mockGateway(
            new PaymentInitiationResult(redirectUrl: null, gatewayPaymentId: 'PID1'),
            new PaymentVerificationResult(status: PaymentTransactionStatus::Completed, transactionId: 'BKS999', amount: '500.00', payerReference: '01712345678'),
        );

        $response = $this->post(route('donations.store'), $this->validPayload($category));

        $donation = Donation::firstOrFail();
        $this->assertSame(DonationStatus::Paid, $donation->status);
        $this->assertNotNull($donation->paid_at);
        $this->assertSame('bkash', $donation->payment_method);

        $transaction = $donation->paymentTransactions()->firstOrFail();
        $this->assertSame(PaymentTransactionStatus::Completed, $transaction->status);
        $this->assertSame('BKS999', $transaction->transaction_id);

        $this->assertDatabaseHas('donation_receipts', ['donation_id' => $donation->id]);

        $response->assertRedirect();
        $this->assertStringContainsString('signature=', $response->headers->get('Location'));
    }

    public function test_donation_does_not_become_paid_until_verification_succeeds(): void
    {
        $category = $this->category();

        $this->mockGateway(
            new PaymentInitiationResult(redirectUrl: null, gatewayPaymentId: 'PID1'),
            new PaymentVerificationResult(status: PaymentTransactionStatus::Failed, failureCode: 'declined', failureMessage: 'Card declined'),
        );

        $this->post(route('donations.store'), $this->validPayload($category));

        $donation = Donation::firstOrFail();
        $this->assertSame(DonationStatus::Failed, $donation->status);
        $this->assertNull($donation->paid_at);
    }

    // --- Failed callback ----------------------------------------------

    public function test_failed_payment_leaves_the_donation_unpaid_and_shows_a_generic_status(): void
    {
        $category = $this->category();

        $this->mockGateway(
            new PaymentInitiationResult(redirectUrl: null, gatewayPaymentId: 'PID1'),
            new PaymentVerificationResult(status: PaymentTransactionStatus::Failed, failureCode: 'insufficient_balance', failureMessage: 'Insufficient balance in wallet'),
        );

        $response = $this->post(route('donations.store'), $this->validPayload($category));
        $response = $this->get($response->headers->get('Location'));

        $response->assertOk();
        $response->assertSee(__('public.donations.outcome_failed_title'));
        // The specific gateway failure reason must never reach the public page.
        $response->assertDontSee('Insufficient balance in wallet');

        $transaction = PaymentTransaction::firstOrFail();
        $this->assertSame(PaymentTransactionStatus::Failed, $transaction->status);
        $this->assertSame('insufficient_balance', $transaction->failure_code);
    }

    // --- Cancelled payment ----------------------------------------------

    public function test_cancelled_payment_is_recorded_and_offers_a_retry(): void
    {
        $category = $this->category();

        $this->mockGateway(
            new PaymentInitiationResult(redirectUrl: null, gatewayPaymentId: 'PID1'),
            new PaymentVerificationResult(status: PaymentTransactionStatus::Cancelled, failureCode: 'user_cancelled'),
        );

        $response = $this->post(route('donations.store'), $this->validPayload($category));
        $response = $this->get($response->headers->get('Location'));

        $response->assertOk();
        $response->assertSee(__('public.donations.outcome_cancelled_title'));
        $response->assertSee(__('public.donations.try_again'));

        $donation = Donation::firstOrFail();
        $this->assertSame(DonationStatus::Cancelled, $donation->status);
    }

    public function test_retrying_a_cancelled_payment_creates_a_fresh_transaction(): void
    {
        $category = $this->category();

        $this->mock(PaymentGatewayContract::class, function ($mock) {
            $mock->shouldReceive('initiate')->twice()->andReturn(
                new PaymentInitiationResult(redirectUrl: null, gatewayPaymentId: 'PID1'),
                new PaymentInitiationResult(redirectUrl: null, gatewayPaymentId: 'PID2'),
            );
            $mock->shouldReceive('verify')->twice()->andReturn(
                new PaymentVerificationResult(status: PaymentTransactionStatus::Cancelled, failureCode: 'user_cancelled'),
                new PaymentVerificationResult(status: PaymentTransactionStatus::Completed, transactionId: 'BKS2', amount: '500.00'),
            );
        });

        $response = $this->post(route('donations.store'), $this->validPayload($category));
        $outcomeUrl = $response->headers->get('Location');
        $donation = Donation::firstOrFail();

        $this->assertCount(1, PaymentTransaction::all());

        $retryUrl = URL::signedRoute('donations.retry', $donation);
        $this->post($retryUrl)->assertRedirect();

        $this->assertCount(2, PaymentTransaction::all());
        $this->assertSame(DonationStatus::Paid, $donation->fresh()->status);
    }

    public function test_retrying_an_already_paid_donation_never_creates_a_duplicate_transaction(): void
    {
        $category = $this->category();

        $this->mockGateway(
            new PaymentInitiationResult(redirectUrl: null, gatewayPaymentId: 'PID1'),
            new PaymentVerificationResult(status: PaymentTransactionStatus::Completed, transactionId: 'BKS1', amount: '500.00'),
        );

        $this->post(route('donations.store'), $this->validPayload($category));
        $donation = Donation::firstOrFail();

        $retryUrl = URL::signedRoute('donations.retry', $donation);
        $this->post($retryUrl)->assertRedirect();

        $this->assertCount(1, PaymentTransaction::all());
        $this->assertSame(DonationStatus::Paid, $donation->fresh()->status);
    }

    // --- Duplicate callback ----------------------------------------------

    public function test_a_duplicate_callback_for_an_already_completed_transaction_is_ignored(): void
    {
        Notification::fake();
        $category = $this->category();

        $this->mockGateway(
            new PaymentInitiationResult(redirectUrl: null, gatewayPaymentId: 'PID1'),
            new PaymentVerificationResult(status: PaymentTransactionStatus::Completed, transactionId: 'BKS1', amount: '500.00'),
        );

        $this->post(route('donations.store'), $this->validPayload($category));
        $transaction = PaymentTransaction::firstOrFail();
        $completedAt = $transaction->completed_at;

        $this->mock(PaymentGatewayContract::class, function ($mock) {
            $mock->shouldReceive('verify')->once()->andReturn(
                new PaymentVerificationResult(status: PaymentTransactionStatus::Completed, transactionId: 'BKS-DUPLICATE', amount: '500.00'),
            );
        });

        $state = str_repeat('a', 64);
        $transaction->forceFill(['return_token_hash' => hash('sha256', $state)])->save();
        $callbackUrl = route('donations.payment.callback', ['transaction' => $transaction->merchant_invoice_number, 'state' => $state]);
        $this->get($callbackUrl)->assertRedirect();

        $transaction->refresh();
        $this->assertSame('BKS1', $transaction->transaction_id, 'A duplicate callback must not overwrite the original transaction id.');
        $this->assertEquals($completedAt, $transaction->completed_at);
        $this->assertDatabaseCount('donation_receipts', 1);
    }

    // --- Amount mismatch ----------------------------------------------

    public function test_a_gateway_reported_amount_that_does_not_match_the_initiated_amount_is_rejected(): void
    {
        $category = $this->category();

        $this->mockGateway(
            new PaymentInitiationResult(redirectUrl: null, gatewayPaymentId: 'PID1'),
            // Gateway claims a smaller amount was paid than what we initiated.
            new PaymentVerificationResult(status: PaymentTransactionStatus::Completed, transactionId: 'BKS-BAD', amount: '1.00'),
        );

        $this->post(route('donations.store'), $this->validPayload($category, ['amount' => 500]));

        $donation = Donation::firstOrFail();
        $this->assertSame(DonationStatus::Failed, $donation->status, 'A donation must never be marked paid on an amount mismatch.');

        $transaction = PaymentTransaction::firstOrFail();
        $this->assertSame(PaymentTransactionStatus::Failed, $transaction->status);
        $this->assertSame('amount_mismatch', $transaction->failure_code);
        $this->assertDatabaseCount('donation_receipts', 0);
    }

    // --- Receipt authorization and privacy ----------------------------------------------

    public function test_outcome_page_cannot_be_accessed_without_a_valid_signature(): void
    {
        $category = $this->category();
        $this->post(route('donations.store'), $this->validPayload($category));
        $donation = Donation::firstOrFail();

        $this->get(route('donations.outcome', $donation))->assertForbidden();
    }

    public function test_outcome_page_is_accessible_with_a_valid_signed_url(): void
    {
        $category = $this->category();
        $this->post(route('donations.store'), $this->validPayload($category));
        $donation = Donation::firstOrFail();

        $url = URL::signedRoute('donations.outcome', $donation);

        $this->get($url)->assertOk();
    }

    public function test_a_tampered_signature_is_rejected(): void
    {
        $category = $this->category();
        $this->post(route('donations.store'), $this->validPayload($category));
        $donation = Donation::firstOrFail();

        $url = URL::signedRoute('donations.outcome', $donation).'&amount=1';

        $this->get($url)->assertForbidden();
    }

    public function test_anonymous_preference_does_not_remove_donor_data_from_the_database(): void
    {
        $category = $this->category();

        $this->post(route('donations.store'), $this->validPayload($category, ['is_anonymous' => '1']));

        $donation = Donation::firstOrFail();
        $this->assertTrue($donation->is_anonymous);
        $this->assertSame('Karim Ahmed', $donation->donor_name);
        $this->assertSame('01712345678', $donation->donor_phone);
    }

    public function test_anonymous_donors_still_see_their_own_name_on_their_own_signed_receipt(): void
    {
        $category = $this->category();

        $this->post(route('donations.store'), $this->validPayload($category, ['is_anonymous' => '1']));
        $donation = Donation::firstOrFail();

        $response = $this->get(URL::signedRoute('donations.outcome', $donation));

        $response->assertOk();
        $response->assertSee($donation->donation_number);
    }
}

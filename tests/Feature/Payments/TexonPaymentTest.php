<?php

namespace Tests\Feature\Payments;

use App\Actions\Donations\InitiateGuestDonationPayment;
use App\Actions\Donations\ProcessPaymentCallback;
use App\Actions\Donations\RetryDonationPayment;
use App\Enums\DonationStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentTransactionStatus;
use App\Models\DonationCategory;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\Payments\TexonGateway;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TexonPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_signed_webhook_is_exempt_from_csrf(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->webhook(['event' => 'test.ping'])->assertNoContent();
        $this->post('/donate', [])->assertStatus(419);
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['payments.driver' => 'texon', 'payments.texon.api_key' => 'tx_test_example', 'payments.texon.webhook_secret' => 'webhook-example-secret-123', 'payments.texon.mode' => 'sandbox']);
        Http::preventStrayRequests();
        Notification::fake();
    }

    private function payment(PaymentTransaction $tx, array $overrides = []): array
    {
        return array_replace([
            'id' => $tx->gateway_payment_id ?: 'texon-payment-1', 'order_id' => $tx->merchant_invoice_number,
            'amount' => (float) $tx->amount, 'currency' => 'BDT', 'mode' => 'sandbox', 'status' => 'success',
            'eps_transaction_id' => 'EPS-12345', 'payment_url' => 'https://pay.texonltd.com/pay/texon-payment-1',
        ], $overrides);
    }

    private function transaction(array $overrides = []): PaymentTransaction
    {
        return PaymentTransaction::factory()->create($overrides + ['gateway' => PaymentGateway::Texon, 'status' => PaymentTransactionStatus::Pending]);
    }

    private function webhook(array $event, ?string $signature = null, ?int $timestamp = null)
    {
        $body = json_encode($event);
        $t = $timestamp ?? now()->timestamp;
        $signature ??= 't='.$t.',v1='.hash_hmac('sha256', $t.'.'.$body, config('payments.texon.webhook_secret'));

        return $this->call('POST', '/payments/texon/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_TEXON_SIGNATURE' => $signature], $body);
    }

    public function test_guest_checkout_redirects_to_texon_and_does_not_mark_paid(): void
    {
        $category = DonationCategory::factory()->create(['is_active' => true, 'accepts_public_donations' => true, 'minimum_amount' => 1]);
        Http::fake(fn ($request) => Http::response([
            'id' => 'texon-payment-1', 'order_id' => $request['order_id'], 'amount' => 500, 'currency' => 'BDT', 'mode' => 'sandbox', 'status' => 'pending',
            'payment_url' => 'https://pay.texonltd.com/pay/texon-payment-1', 'expires_at' => now()->addHour()->toIso8601String(),
        ], 201));
        $this->post('/donate', [
            'donation_category_id' => $category->id, 'donor_name' => 'A Donor', 'donor_phone' => '01712345678', 'amount' => 500,
            'website' => '', 'form_rendered_at' => Crypt::encryptString((string) now()->subSeconds(10)->timestamp),
        ])->assertStatus(303)->assertRedirect('https://pay.texonltd.com/pay/texon-payment-1');
        $tx = PaymentTransaction::sole();
        $this->assertSame(DonationStatus::Pending, $tx->donation->status);
        $this->assertDatabaseCount('donation_receipts', 0);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer tx_test_example') && str_contains($request['success_url'], 'state='));
        $this->assertStringNotContainsString('tx_test_', json_encode($tx->request_payload));
    }

    public function test_homepage_donate_opens_texon_checkout_with_email_or_phone(): void
    {
        $category = DonationCategory::factory()->create(['is_active' => true, 'accepts_public_donations' => true, 'minimum_amount' => 1]);
        Http::fake(fn ($request) => Http::response([
            'id' => 'checkout-'.$request['order_id'], 'order_id' => $request['order_id'],
            'amount' => 500, 'currency' => 'BDT', 'mode' => 'sandbox', 'status' => 'pending',
            'payment_url' => 'https://pay.texonltd.com/pay/checkout-'.$request['order_id'],
        ], 201));

        foreach (['donor@example.com', '01712345678'] as $contact) {
            $response = $this->post('/donate/quick', [
                'donation_category_id' => $category->id, 'contact' => $contact, 'amount' => 500,
                'website' => '', 'form_rendered_at' => Crypt::encryptString((string) now()->subSeconds(10)->timestamp),
            ]);
            $tx = PaymentTransaction::latest('id')->firstOrFail();
            $response->assertStatus(303)->assertRedirect('https://pay.texonltd.com/pay/checkout-'.$tx->merchant_invoice_number);
            $this->assertSame(DonationStatus::Pending, $tx->donation->status);
        }

        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => ($request['customer']['email'] ?? null) === 'donor@example.com');
        Http::assertSent(fn ($request) => ($request['customer']['phone'] ?? null) === '01712345678');
        $this->assertDatabaseCount('donation_receipts', 0);
    }

    public function test_unsigned_or_wrong_state_cannot_mint_receipt_links(): void
    {
        $tx = $this->transaction(['return_token_hash' => hash('sha256', str_repeat('a', 64))]);
        $this->get(route('donations.payment.callback', $tx))->assertForbidden();
        $this->get(route('donations.payment.callback', ['transaction' => $tx->merchant_invoice_number, 'state' => str_repeat('b', 64)]))->assertForbidden();
        $this->get(route('donations.outcome', $tx->donation))->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_browser_return_queries_api_and_ignores_forged_success(): void
    {
        $state = str_repeat('a', 64);
        $tx = $this->transaction(['return_token_hash' => hash('sha256', $state)]);
        Http::fake(['*' => Http::response($this->payment($tx, ['status' => 'pending']))]);
        $this->get(route('donations.payment.callback', ['transaction' => $tx->merchant_invoice_number, 'state' => $state, 'status' => 'success']))->assertRedirect();
        $this->assertSame(PaymentTransactionStatus::Pending, $tx->fresh()->status);
        $this->assertNotSame(DonationStatus::Paid, $tx->donation->fresh()->status);
    }

    public function test_verified_webhook_is_idempotent_and_does_not_disclose_receipt(): void
    {
        $tx = $this->transaction();
        Http::fake(['*' => Http::response($this->payment($tx))]);
        $event = ['event' => 'payment.succeeded', 'data' => ['id' => $tx->gateway_payment_id, 'order_id' => $tx->merchant_invoice_number]];
        $this->webhook($event)->assertNoContent()->assertHeaderMissing('Location');
        $this->webhook($event)->assertNoContent();
        $this->assertSame(DonationStatus::Paid, $tx->donation->fresh()->status);
        $this->assertDatabaseCount('donation_receipts', 1);
    }

    public function test_invalid_and_stale_webhooks_are_rejected_before_api_access(): void
    {
        $event = ['event' => 'test.ping'];
        $this->webhook($event, 't='.now()->timestamp.',v1='.str_repeat('0', 64))->assertStatus(400);
        $this->webhook($event, timestamp: now()->subMinutes(6)->timestamp)->assertStatus(400);
        $this->webhook($event)->assertNoContent();
        Http::assertNothingSent();
    }

    public function test_signed_webhook_cannot_override_api_amount_or_currency(): void
    {
        $tx = $this->transaction();
        Http::fake(['*' => Http::response($this->payment($tx, ['amount' => 1, 'currency' => 'USD']))]);
        $this->webhook(['event' => 'payment.succeeded', 'data' => ['id' => $tx->gateway_payment_id]])->assertStatus(500);
        $this->assertDatabaseCount('donation_receipts', 0);
        $this->assertNotSame(DonationStatus::Paid, $tx->donation->fresh()->status);
    }

    public function test_duplicate_gateway_reference_cannot_settle_two_donations(): void
    {
        $a = $this->transaction();
        $b = $this->transaction();
        Http::fake(fn ($request) => Http::response($this->payment(str_contains($request->url(), $a->gateway_payment_id) ? $a : $b)));
        $action = app(ProcessPaymentCallback::class);
        $gateway = app(TexonGateway::class);
        $action->handle($a, $gateway->verify($a, []));
        try {
            $action->handle($b, $gateway->verify($b, []));
            $this->fail('Duplicate settlement accepted.');
        } catch (UniqueConstraintViolationException $exception) {
        }
        $this->assertDatabaseCount('donation_receipts', 1);
        $this->assertNotSame(DonationStatus::Paid, $b->donation->fresh()->status);
    }

    public function test_retry_reuses_an_open_checkout_without_creating_another_charge(): void
    {
        $tx = $this->transaction(['checkout_url' => 'https://pay.texonltd.com/pay/open']);
        Http::fake(['*' => Http::response($this->payment($tx, ['status' => 'pending']))]);
        $result = app(RetryDonationPayment::class)->handle($tx->donation);
        $this->assertSame($tx->id, $result->id);
        $this->assertDatabaseCount('payment_transactions', 1);
        Http::assertNotSent(fn ($request) => $request->method() === 'POST');
    }

    public function test_attempt_that_never_reached_texon_continues_with_the_same_invoice_and_return_state(): void
    {
        $user = User::factory()->create();
        $tx = $this->transaction(['status' => PaymentTransactionStatus::Initiated, 'gateway_payment_id' => null]);
        $tx->donation->update(['user_id' => $user->id, 'status' => DonationStatus::Pending]);
        Http::fake(fn ($request) => $request->method() === 'GET'
            ? Http::response(['error' => ['code' => 'not_found']], 404)
            : Http::response($this->payment($tx, ['id' => 'new-1', 'status' => 'pending', 'payment_url' => 'https://pay.texonltd.com/pay/new-1']), 201));

        $this->actingAs($user)->get(route('dashboard.donations.show', $tx->donation))->assertSee(route('dashboard.donations.retry', $tx->donation));
        $this->post(route('dashboard.donations.retry', $tx->donation))->assertStatus(303)->assertRedirect('https://pay.texonltd.com/pay/new-1');

        $this->assertDatabaseCount('payment_transactions', 1);
        Http::assertSent(function ($request) use ($tx) {
            if ($request->method() !== 'POST') {
                return false;
            }
            parse_str(parse_url($request['success_url'], PHP_URL_QUERY), $query);

            return $request['order_id'] === $tx->merchant_invoice_number
                && hash_equals($tx->fresh()->return_token_hash, hash('sha256', $query['state']));
        });
    }

    public function test_continuing_an_expired_checkout_starts_a_new_one(): void
    {
        $expired = $this->transaction(['checkout_url' => 'https://pay.texonltd.com/pay/old']);
        Http::fake(fn ($request) => $request->method() === 'GET'
            ? Http::response($this->payment($expired, ['status' => 'expired']))
            : Http::response(['id' => 'new-2', 'order_id' => $request['order_id'], 'amount' => $request['amount'], 'currency' => 'BDT', 'mode' => 'sandbox', 'status' => 'pending', 'payment_url' => 'https://pay.texonltd.com/pay/new-2'], 201));
        $result = app(RetryDonationPayment::class)->handle($expired->donation);
        $this->assertNotSame($expired->id, $result->id);
        $this->assertSame('https://pay.texonltd.com/pay/new-2', $result->checkout_url);
    }

    public function test_continuing_a_checkout_that_was_already_paid_settles_it_without_a_new_charge(): void
    {
        $tx = $this->transaction(['checkout_url' => 'https://pay.texonltd.com/pay/open']);
        Http::fake(['*' => Http::response($this->payment($tx))]);
        $this->assertSame($tx->id, app(RetryDonationPayment::class)->handle($tx->donation)->id);
        $this->assertSame(DonationStatus::Paid, $tx->donation->fresh()->status);
        Http::assertNotSent(fn ($request) => $request->method() === 'POST');
    }

    public function test_member_returns_to_their_portal_with_a_success_message(): void
    {
        $state = str_repeat('a', 64);
        $user = User::factory()->create();
        $tx = $this->transaction(['return_token_hash' => hash('sha256', $state)]);
        $tx->donation->update(['user_id' => $user->id, 'status' => DonationStatus::Pending]);
        Http::fake(['*' => Http::response($this->payment($tx))]);
        $url = route('donations.payment.callback', ['transaction' => $tx->merchant_invoice_number, 'state' => $state]);

        // Someone else, or a browser without the session, gets the signed public page instead.
        $this->assertStringContainsString('signature=', $this->get($url)->headers->get('Location'));

        $this->actingAs($user)->get($url.'?payment_id='.$tx->gateway_payment_id.'&status=success')
            ->assertRedirect(route('dashboard.donations.show', $tx->donation));
        $this->get(route('dashboard.donations.show', $tx->donation))->assertOk()
            ->assertSee(__('member-area.donations.payment_success', ['number' => $tx->donation->donation_number]))->assertSee($tx->donation->fresh()->receipt->receipt_number);
    }

    public function test_unsuccessful_return_shows_no_success_message(): void
    {
        $state = str_repeat('a', 64);
        $user = User::factory()->create();
        $tx = $this->transaction(['return_token_hash' => hash('sha256', $state)]);
        $tx->donation->update(['user_id' => $user->id, 'status' => DonationStatus::Pending]);
        Http::fake(['*' => Http::response($this->payment($tx, ['status' => 'cancelled']))]);
        $this->actingAs($user)->get(route('donations.payment.callback', ['transaction' => $tx->merchant_invoice_number, 'state' => $state, 'status' => 'success']))
            ->assertRedirect(route('dashboard.donations.show', $tx->donation))->assertSessionMissing('status');
        $this->assertSame(DonationStatus::Cancelled, $tx->donation->fresh()->status);
    }

    public function test_browser_may_follow_the_form_redirect_to_texon(): void
    {
        $this->assertStringContainsString("form-action 'self' https://pay.texonltd.com", $this->get('/donate')->headers->get('Content-Security-Policy'));
    }

    public function test_signed_in_member_using_the_homepage_form_keeps_it_in_their_history(): void
    {
        $user = User::factory()->create();
        $category = DonationCategory::factory()->create(['minimum_amount' => 1]);
        Http::fake(['*' => Http::failedConnection()]);
        $this->actingAs($user)->post('/donate/quick', [
            'donation_category_id' => $category->id, 'contact' => '01712345678', 'amount' => 500,
            'website' => '', 'form_rendered_at' => Crypt::encryptString((string) now()->subSeconds(10)->timestamp),
        ])->assertRedirect();
        $this->assertSame($user->name, $user->donations()->sole()->donor_name);
    }

    public function test_network_timeout_keeps_one_recoverable_attempt(): void
    {
        Http::fake(['*' => Http::failedConnection()]);
        $donation = app(InitiateGuestDonationPayment::class)->handle([
            'donation_category_id' => DonationCategory::factory()->create()->id, 'donor_name' => 'Donor', 'amount' => 500,
        ]);
        app(RetryDonationPayment::class)->handle($donation);
        $this->assertDatabaseCount('payment_transactions', 1);
        $this->assertSame(PaymentTransactionStatus::Initiated, PaymentTransaction::sole()->status);
        $invoice = PaymentTransaction::sole()->merchant_invoice_number;
        Http::assertNotSent(fn ($request) => $request->method() === 'POST' && $request['order_id'] !== $invoice);
    }

    public function test_reconciliation_recovers_checkout_by_order_after_interrupted_initiation(): void
    {
        $tx = $this->transaction(['gateway_payment_id' => null, 'created_at' => now()->subMinutes(5)]);
        Http::fake(['*' => Http::response($this->payment($tx))]);
        $this->artisan('payments:reconcile')->assertSuccessful();
        $this->assertSame(DonationStatus::Paid, $tx->donation->fresh()->status);
        Http::assertSent(fn ($request) => $request->method() === 'GET' && str_contains($request->url(), 'order%3A'));
    }

    public function test_failed_payment_updates_donation_reporting_and_can_be_retried(): void
    {
        $tx = $this->transaction();
        Http::fake(['*' => Http::response($this->payment($tx, ['status' => 'failed']))]);
        $this->webhook(['event' => 'payment.failed', 'data' => ['id' => $tx->gateway_payment_id]])->assertNoContent();
        $this->assertSame(DonationStatus::Failed, $tx->donation->fresh()->status);
    }

    public function test_wrong_order_mode_and_untrusted_checkout_host_are_not_accepted(): void
    {
        $tx = $this->transaction();
        $responses = Http::fakeSequence();
        foreach ([['order_id' => 'OTHER'], ['mode' => 'live'], ['id' => 'OTHER'], ['payment_url' => 'https://evil.test/pay/x']] as $override) {
            $responses->push($this->payment($tx, $override));
        }
        foreach ([['order_id' => 'OTHER'], ['mode' => 'live'], ['id' => 'OTHER']] as $override) {
            try {
                app(TexonGateway::class)->verify($tx, []);
                $this->fail('Invalid payment accepted.');
            } catch (\RuntimeException $exception) {
                $this->assertStringContainsString('did not match', $exception->getMessage());
            }
        }
        $this->expectException(\RuntimeException::class);
        app(TexonGateway::class)->initiate($tx->donation, $tx);
    }

    public function test_full_refund_webhook_updates_donation_and_prevents_recharge(): void
    {
        $tx = $this->transaction();
        Http::fakeSequence()->push($this->payment($tx))->push($this->payment($tx, ['status' => 'refunded']));
        $this->webhook(['event' => 'payment.succeeded', 'data' => ['id' => $tx->gateway_payment_id]])->assertNoContent();
        $this->webhook(['event' => 'refund.processed', 'data' => ['payment_id' => $tx->gateway_payment_id]])->assertNoContent();
        $this->assertSame(DonationStatus::Refunded, $tx->donation->fresh()->status);
        app(RetryDonationPayment::class)->handle($tx->donation);
        $this->assertDatabaseCount('payment_transactions', 1);
    }

    public function test_rejected_checkout_is_marked_failed_and_order_ids_never_repeat(): void
    {
        $user = User::factory()->create();
        $category = DonationCategory::factory()->create(['minimum_amount' => 1]);
        Http::fake(['*' => Http::response(['error' => ['code' => 'unauthorized']], 401)]);

        $this->actingAs($user)->post(route('dashboard.donate.store'), [
            'donation_category_id' => $category->id, 'donation_month' => now()->format('Y-m'), 'amount' => 100,
        ])->assertRedirect(route('dashboard.donations.show', $user->donations()->sole()));

        $tx = PaymentTransaction::sole();
        $this->assertSame('gateway_rejected', $tx->failure_code);
        $this->assertSame(DonationStatus::Failed, $tx->donation->status);
        $this->assertMatchesRegularExpression('/^INV-\d{4}-\d{6}-[A-Z0-9]{6}$/', $tx->merchant_invoice_number);
        Http::assertSentCount(1);
    }
}

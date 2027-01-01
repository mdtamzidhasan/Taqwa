<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGatewayContract;
use App\Enums\PaymentTransactionStatus;
use App\Models\Donation;
use App\Models\PaymentTransaction;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class TexonGateway implements PaymentGatewayContract
{
    protected function client(): PendingRequest
    {
        $key = config('payments.texon.api_key');
        $prefix = config('payments.texon.mode') === 'live' ? 'tx_live_' : 'tx_test_';
        if (! is_string($key) || ! str_starts_with($key, $prefix)) {
            throw new RuntimeException('Texon Pay credentials do not match the configured mode.');
        }

        return Http::baseUrl(config('payments.texon.base_url'))->withToken($key)
            ->acceptJson()->asJson()->connectTimeout(5)->timeout(12)
            // Safe to repeat: GETs, and POST /payments is idempotent per order_id + amount.
            ->retry(2, 300, fn (Throwable $exception) => $exception instanceof ConnectionException)
            ->withOptions(['allow_redirects' => false]);
    }

    public function initiate(Donation $donation, PaymentTransaction $transaction): PaymentInitiationResult
    {
        // Stable per invoice: re-sending an order returns the payment created
        // first, which keeps the return URL (and state) of that first request.
        $state = hash_hmac('sha256', 'texon-return:'.$transaction->merchant_invoice_number, config('app.key'));
        $transaction->forceFill(['return_token_hash' => hash('sha256', $state)])->save();
        $returnUrl = route('donations.payment.callback', ['transaction' => $transaction->merchant_invoice_number, 'state' => $state]);
        $payload = [
            'order_id' => $transaction->merchant_invoice_number,
            'amount' => (float) $transaction->amount,
            'product_name' => 'Donation — '.Str::limit($donation->program_title_en ?? $donation->donationCategory?->name_en ?? 'Taqwa Welfare Foundation', 150),
            'product_category' => 'Donation',
            'customer' => array_filter(['name' => $donation->donor_name, 'email' => $donation->donor_email, 'phone' => $donation->donor_phone, 'country' => 'BD'], fn ($v) => filled($v)),
            'success_url' => $returnUrl, 'fail_url' => $returnUrl, 'cancel_url' => $returnUrl,
            'expires_in_minutes' => config('payments.texon.expires_in_minutes'),
            'metadata' => array_filter(['donation_number' => $donation->donation_number, 'program_id' => $donation->program_id ? (string) $donation->program_id : null], fn ($value) => $value !== null),
        ];
        // On an ambiguous timeout, reconcile this order; do not create a new invoice.
        $payment = $this->client()->post('/payments', $payload)->throw()->json();
        $this->validateIdentity($transaction, $payment);
        if (! $this->validCheckoutUrl($payment['payment_url'] ?? null)) {
            throw new RuntimeException('Texon Pay returned an invalid checkout URL.');
        }
        $transaction->forceFill(['expires_at' => $payment['expires_at'] ?? null])->save();

        return new PaymentInitiationResult(
            redirectUrl: $payment['payment_url'], gatewayPaymentId: $payment['id'],
            requestPayload: ['order_id' => $transaction->merchant_invoice_number, 'amount' => (string) $transaction->amount, 'currency' => $transaction->currency],
            responsePayload: $this->safePayload($payment),
        );
    }

    public function verify(PaymentTransaction $transaction, array $callbackPayload): PaymentVerificationResult
    {
        $reference = $transaction->gateway_payment_id ?: 'order:'.$transaction->merchant_invoice_number;
        $payment = $this->client()->get('/payments/'.rawurlencode($reference))->throw()->json();
        $this->validateIdentity($transaction, $payment);
        if (! $transaction->gateway_payment_id) {
            $transaction->forceFill([
                'gateway_payment_id' => $payment['id'],
                'checkout_url' => $this->validCheckoutUrl($payment['payment_url'] ?? null) ? $payment['payment_url'] : null,
                'expires_at' => $payment['expires_at'] ?? null,
            ])->save();
        }
        $status = match ($payment['status'] ?? null) {
            'success', 'partially_refunded', 'refunded' => PaymentTransactionStatus::Completed,
            'failed', 'expired' => PaymentTransactionStatus::Failed,
            'cancelled' => PaymentTransactionStatus::Cancelled,
            'pending', 'processing' => PaymentTransactionStatus::Pending,
            default => throw new RuntimeException('Texon Pay returned an unsupported payment status.'),
        };
        $id = $payment['eps_transaction_id'] ?? $payment['id'];
        if ($status === PaymentTransactionStatus::Completed && (! is_string($id) || $id === '')) {
            throw new RuntimeException('Texon Pay returned no payment reference.');
        }

        return new PaymentVerificationResult(
            status: $status, transactionId: $id, amount: (string) $payment['amount'],
            failureCode: in_array($status, [PaymentTransactionStatus::Failed, PaymentTransactionStatus::Cancelled], true) ? $payment['status'] : null,
            rawPayload: $this->safePayload($payment), currency: $payment['currency'],
        );
    }

    protected function validateIdentity(PaymentTransaction $transaction, mixed $payment): void
    {
        if (! is_array($payment) || ! is_string($payment['id'] ?? null) || $payment['id'] === ''
            || ($payment['order_id'] ?? null) !== $transaction->merchant_invoice_number
            || ($transaction->gateway_payment_id && $payment['id'] !== $transaction->gateway_payment_id)
            || ($payment['currency'] ?? null) !== $transaction->currency
            || ($payment['mode'] ?? null) !== config('payments.texon.mode')
            || ! preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', (string) ($payment['amount'] ?? ''))
            || bccomp((string) $payment['amount'], (string) $transaction->amount, 2) !== 0) {
            throw new RuntimeException('Texon Pay payment identity, mode, currency or amount did not match.');
        }
    }

    protected function validCheckoutUrl(mixed $url): bool
    {
        return is_string($url) && parse_url($url, PHP_URL_SCHEME) === 'https'
            && parse_url($url, PHP_URL_HOST) === 'pay.texonltd.com'
            && ! parse_url($url, PHP_URL_USER) && ! parse_url($url, PHP_URL_PASS)
            && in_array(parse_url($url, PHP_URL_PORT), [null, 443], true)
            && str_starts_with(parse_url($url, PHP_URL_PATH) ?? '', '/pay/');
    }

    protected function safePayload(array $payment): array
    {
        return array_intersect_key($payment, array_flip(['id', 'order_id', 'mode', 'amount', 'currency', 'status', 'eps_transaction_id', 'payment_method', 'paid_at', 'expires_at']));
    }
}

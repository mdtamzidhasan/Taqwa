<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGatewayContract;
use App\Enums\PaymentTransactionStatus;
use App\Models\Donation;
use App\Models\PaymentTransaction;
use Illuminate\Support\Str;

/**
 * Stand-in for the real bKash integration. It settles every payment
 * synchronously (no hosted checkout redirect, no separate callback delivery)
 * so the guest donation flow can be exercised end-to-end today. The real
 * gateway service — token exchange, Create/Execute/Query Payment against
 * bKash's API — is a separate step; only this class changes when it lands.
 */
class FakeBkashGateway implements PaymentGatewayContract
{
    public function initiate(Donation $donation, PaymentTransaction $transaction): PaymentInitiationResult
    {
        $gatewayPaymentId = 'FAKE'.strtoupper(Str::random(12));

        return new PaymentInitiationResult(
            redirectUrl: null,
            gatewayPaymentId: $gatewayPaymentId,
            requestPayload: [
                'amount' => (string) $transaction->amount,
                'currency' => $transaction->currency,
                'merchantInvoiceNumber' => $transaction->merchant_invoice_number,
                'intent' => $transaction->intent->value,
            ],
            responsePayload: [
                'paymentID' => $gatewayPaymentId,
                'transactionStatus' => 'Initiated',
            ],
        );
    }

    public function verify(PaymentTransaction $transaction, array $callbackPayload): PaymentVerificationResult
    {
        $outcome = $callbackPayload['result'] ?? 'success';

        return match ($outcome) {
            'cancel' => new PaymentVerificationResult(
                status: PaymentTransactionStatus::Cancelled,
                failureCode: 'user_cancelled',
                failureMessage: 'The donor cancelled the payment before it completed.',
                rawPayload: $callbackPayload,
            ),
            'failure' => new PaymentVerificationResult(
                status: PaymentTransactionStatus::Failed,
                failureCode: (string) ($callbackPayload['failure_code'] ?? 'payment_failed'),
                failureMessage: 'The gateway declined this payment.',
                rawPayload: $callbackPayload,
            ),
            default => new PaymentVerificationResult(
                status: PaymentTransactionStatus::Completed,
                transactionId: 'BKS'.now()->format('YmdHis').random_int(1000, 9999),
                // Derived from our own stored transaction record, exactly as a
                // real gateway's query-payment response would be — never from
                // the (client-influenced) $callbackPayload.
                amount: (string) $transaction->amount,
                payerReference: $transaction->customer_mobile,
                rawPayload: $callbackPayload,
            ),
        };
    }
}

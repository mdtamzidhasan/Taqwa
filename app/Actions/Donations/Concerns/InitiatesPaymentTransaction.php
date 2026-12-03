<?php

namespace App\Actions\Donations\Concerns;

use App\Actions\Donations\ProcessPaymentCallback;
use App\Contracts\PaymentGatewayContract;
use App\Enums\PaymentGateway;
use App\Enums\PaymentIntent;
use App\Enums\PaymentTransactionStatus;
use App\Models\Donation;
use App\Models\PaymentTransaction;
use App\Support\PhoneMasker;
use App\Support\SequentialCodeGenerator;
use Illuminate\Support\Facades\Log;

trait InitiatesPaymentTransaction
{
    protected function createAndInitiateTransaction(
        Donation $donation,
        PaymentGatewayContract $gateway,
        ProcessPaymentCallback $processCallback,
    ): PaymentTransaction {
        $transaction = PaymentTransaction::create([
            'donation_id' => $donation->id,
            'gateway' => PaymentGateway::Bkash,
            'merchant_invoice_number' => $this->generateInvoiceNumber(),
            'customer_mobile' => $donation->donor_phone,
            'amount' => $donation->amount,
            'currency' => $donation->currency,
            'intent' => PaymentIntent::Payment,
            'status' => PaymentTransactionStatus::Initiated,
            'initiated_at' => now(),
        ]);

        Log::info('payment_transaction.initiated', [
            'merchant_invoice_number' => $transaction->merchant_invoice_number,
            'donation_id' => $donation->id,
            'donor_phone' => PhoneMasker::mask($donation->donor_phone),
            'amount' => (string) $transaction->amount,
        ]);

        $initiation = $gateway->initiate($donation, $transaction);

        $transaction->forceFill([
            'status' => PaymentTransactionStatus::Pending,
            'gateway_payment_id' => $initiation->gatewayPaymentId,
            'request_payload' => $initiation->requestPayload,
            'response_payload' => $initiation->responsePayload,
        ])->save();

        if ($initiation->redirectUrl === null) {
            $verification = $gateway->verify($transaction, []);
            $processCallback->handle($transaction, $verification);
        }

        return $transaction->fresh();
    }

    protected function generateInvoiceNumber(): string
    {
        return SequentialCodeGenerator::generate(
            PaymentTransaction::class,
            'INV',
            'merchant_invoice_number',
            fn ($query) => $query->whereYear('created_at', now()->year),
        );
    }
}

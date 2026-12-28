<?php

namespace App\Actions\Donations\Concerns;

use App\Actions\Donations\ProcessPaymentCallback;
use App\Contracts\PaymentGatewayContract;
use App\Enums\DonationStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentIntent;
use App\Enums\PaymentTransactionStatus;
use App\Models\Donation;
use App\Models\PaymentTransaction;
use App\Support\PhoneMasker;
use App\Support\SequentialCodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

trait InitiatesPaymentTransaction
{
    protected function createAndInitiateTransaction(
        Donation $donation,
        PaymentGatewayContract $gateway,
        ProcessPaymentCallback $processCallback,
    ): PaymentTransaction {
        $transaction = DB::transaction(function () use ($donation) {
            $lockedDonation = Donation::whereKey($donation->id)->lockForUpdate()->firstOrFail();
            $latest = $lockedDonation->paymentTransactions()->latest('id')->first();
            if ($lockedDonation->status === DonationStatus::Paid || $lockedDonation->status === DonationStatus::Refunded || ($latest && ! $latest->status->isTerminal())) {
                return $latest ?? throw new \RuntimeException('A settled donation cannot be charged again.');
            }
            $lockedDonation->forceFill(['status' => DonationStatus::Pending])->save();

            return PaymentTransaction::create([
                'donation_id' => $donation->id,
                'gateway' => config('payments.driver') === 'texon' ? PaymentGateway::Texon : PaymentGateway::Bkash,
                'merchant_invoice_number' => $this->generateInvoiceNumber(),
                'customer_mobile' => $donation->donor_phone,
                'amount' => $donation->amount,
                'currency' => $donation->currency,
                'intent' => PaymentIntent::Payment,
                'status' => PaymentTransactionStatus::Initiated,
                'initiated_at' => now(),
            ]);
        }, 5);

        if (! $transaction->wasRecentlyCreated) {
            return $transaction;
        }

        Log::info('payment_transaction.initiated', [
            'merchant_invoice_number' => $transaction->merchant_invoice_number,
            'donation_id' => $donation->id,
            'donor_phone' => PhoneMasker::mask($donation->donor_phone),
            'amount' => (string) $transaction->amount,
        ]);

        try {
            $initiation = $gateway->initiate($donation, $transaction);
        } catch (Throwable $exception) {
            // The remote server may have accepted the request: keep this attempt
            // open for reconciliation instead of issuing another charge.
            Log::warning('payment_transaction.initiation_uncertain', ['transaction_id' => $transaction->id, 'exception_class' => $exception::class]);

            return $transaction->fresh();
        }

        $transaction = DB::transaction(function () use ($transaction, $donation, $initiation) {
            Donation::whereKey($donation->id)->lockForUpdate()->firstOrFail();
            $locked = PaymentTransaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();
            if (! $locked->status->isTerminal()) {
                $locked->forceFill([
                    'status' => PaymentTransactionStatus::Pending,
                    'gateway_payment_id' => $initiation->gatewayPaymentId,
                    'request_payload' => $initiation->requestPayload,
                    'response_payload' => $initiation->responsePayload,
                    'checkout_url' => $initiation->redirectUrl,
                ])->save();
            }

            return $locked;
        }, 5);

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

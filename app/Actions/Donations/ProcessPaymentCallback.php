<?php

namespace App\Actions\Donations;

use App\Enums\DonationStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentTransactionStatus;
use App\Models\Donation;
use App\Models\DonationReceipt;
use App\Models\PaymentTransaction;
use App\Notifications\DonationReceiptReady;
use App\Services\Payments\PaymentVerificationResult;
use App\Support\PhoneMasker;
use App\Support\SequentialCodeGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Throwable;

class ProcessPaymentCallback
{
    /**
     * Apply a gateway's verification outcome to a transaction. Idempotent —
     * a transaction already in a terminal state (Completed/Failed/Cancelled)
     * is left untouched and its existing outcome is simply returned, so a
     * duplicate callback delivery (which gateways do send) never
     * double-processes or double-charges.
     *
     * Amount is trusted only from $result (which callers must have derived
     * from the gateway's own authoritative record) — never from raw
     * client-supplied callback parameters. A mismatch against what we
     * initiated is treated as a failure, not a payment.
     */
    public function handle(PaymentTransaction $transaction, PaymentVerificationResult $result): PaymentTransaction
    {
        return DB::transaction(function () use ($transaction, $result) {
            $donation = Donation::whereKey($transaction->donation_id)->lockForUpdate()->firstOrFail();
            /** @var PaymentTransaction $locked */
            $locked = PaymentTransaction::query()->whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($locked->status->isTerminal() && ! ($locked->gateway === PaymentGateway::Texon && $locked->status !== PaymentTransactionStatus::Completed && $result->status === PaymentTransactionStatus::Completed)) {
                if ($locked->status === PaymentTransactionStatus::Completed && ($result->rawPayload['status'] ?? null) === 'refunded') {
                    $donation->forceFill(['status' => DonationStatus::Refunded])->save();
                    $locked->forceFill(['verification_payload' => $this->sanitize($result->rawPayload)])->save();
                }
                Log::info('payment_transaction.duplicate_callback_ignored', [
                    'merchant_invoice_number' => $locked->merchant_invoice_number,
                    'existing_status' => $locked->status->value,
                ]);

                return $locked;
            }

            if ($result->status === PaymentTransactionStatus::Completed) {
                return $this->complete($locked, $result);
            }

            $locked->forceFill([
                'status' => $result->status,
                'failure_code' => $result->failureCode,
                'failure_message' => $result->failureMessage,
                'callback_payload' => $this->sanitize($result->rawPayload),
                'completed_at' => $result->status->isTerminal() ? now() : null,
            ])->save();

            if ($result->status->isTerminal() && ! in_array($donation->status, [DonationStatus::Paid, DonationStatus::Refunded], true)) {
                $donation->forceFill(['status' => $result->status === PaymentTransactionStatus::Cancelled ? DonationStatus::Cancelled : DonationStatus::Failed])->save();
            }

            Log::warning('payment_transaction.'.$result->status->value, [
                'merchant_invoice_number' => $locked->merchant_invoice_number,
                'donation_id' => $locked->donation_id,
                'failure_code' => $result->failureCode,
            ]);

            return $locked;
        });
    }

    protected function complete(PaymentTransaction $locked, PaymentVerificationResult $result): PaymentTransaction
    {
        if ($result->amount === null || ! preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $result->amount)
            || ($result->currency !== null && $result->currency !== $locked->currency)
            || bccomp((string) $result->amount, (string) $locked->amount, 2) !== 0) {
            $locked->forceFill([
                'status' => PaymentTransactionStatus::Failed,
                'failure_code' => 'amount_mismatch',
                'failure_message' => 'The amount confirmed by the gateway did not match the amount initiated.',
                'callback_payload' => $this->sanitize($result->rawPayload),
                'completed_at' => now(),
            ])->save();
            $locked->donation()->whereNotIn('status', [DonationStatus::Paid->value, DonationStatus::Refunded->value])->update(['status' => DonationStatus::Failed->value]);

            Log::warning('payment_transaction.amount_mismatch', [
                'merchant_invoice_number' => $locked->merchant_invoice_number,
                'donation_id' => $locked->donation_id,
                'expected_amount' => (string) $locked->amount,
                'gateway_amount' => (string) $result->amount,
            ]);

            return $locked;
        }

        $locked->forceFill([
            'status' => PaymentTransactionStatus::Completed,
            'transaction_id' => $result->transactionId,
            'settlement_reference' => $result->transactionId ? hash('sha256', $locked->gateway->value.':'.$result->transactionId) : null,
            'payer_reference' => $result->payerReference,
            'callback_payload' => $this->sanitize($result->rawPayload),
            'verification_payload' => $this->sanitize($result->rawPayload),
            'completed_at' => now(),
        ])->save();

        /** @var Donation $donation */
        $donation = $locked->donation()->lockForUpdate()->first();

        if (in_array($donation->status, [DonationStatus::Paid, DonationStatus::Refunded], true)) {
            Log::critical('payment_transaction.additional_settlement_requires_review', [
                'donation_id' => $donation->id,
                'transaction_id' => $locked->id,
            ]);
        }

        if (! in_array($donation->status, [DonationStatus::Paid, DonationStatus::Refunded], true)) {
            $donation->forceFill([
                'status' => ($result->rawPayload['status'] ?? null) === 'refunded' ? DonationStatus::Refunded : DonationStatus::Paid,
                'paid_at' => now(),
                'payment_method' => $locked->gateway->value,
                'donation_month' => $donation->program_id ? null : ($donation->donation_month ?? now()->month),
                'donation_year' => $donation->program_id ? null : ($donation->donation_year ?? now()->year),
            ])->save();

            $this->issueReceipt($donation, $locked);
        }

        Log::info('payment_transaction.completed', [
            'merchant_invoice_number' => $locked->merchant_invoice_number,
            'donation_id' => $donation->id,
            'donor_phone' => PhoneMasker::mask($donation->donor_phone),
            'amount' => (string) $locked->amount,
        ]);

        return $locked;
    }

    protected function issueReceipt(Donation $donation, PaymentTransaction $transaction): void
    {
        $receipt = DonationReceipt::create([
            'donation_id' => $donation->id,
            'receipt_number' => SequentialCodeGenerator::generate(
                DonationReceipt::class,
                'RCT',
                'receipt_number',
                fn ($query) => $query->whereYear('created_at', now()->year),
            ),
            'issued_at' => now(),
        ]);

        if (blank($donation->donor_email)) {
            return;
        }

        try {
            $receiptUrl = URL::signedRoute('donations.outcome', $donation);

            Notification::route('mail', $donation->donor_email)
                ->notify(new DonationReceiptReady($donation, $transaction, $receipt, $receiptUrl));
        } catch (Throwable $exception) {
            Log::warning('Donation receipt email could not be sent.', [
                'donation_id' => $donation->id,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * Never persist anything that looks like a credential/secret, even if a
     * gateway (or a forged callback) tries to smuggle one through.
     */
    protected function sanitize(array $payload): array
    {
        $blockedKeys = ['password', 'secret', 'token', 'authorization', 'api_key', 'app_key', 'app_secret'];

        $safe = [];
        foreach ($payload as $key => $value) {
            if (collect($blockedKeys)->contains(fn ($blocked) => str_contains(strtolower((string) $key), $blocked))) {
                continue;
            }
            $safe[$key] = is_array($value) ? $this->sanitize($value) : $value;
        }

        return $safe;
    }
}

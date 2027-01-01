<?php

namespace App\Actions\Donations;

use App\Actions\Donations\Concerns\InitiatesPaymentTransaction;
use App\Contracts\PaymentGatewayContract;
use App\Enums\DonationStatus;
use App\Enums\PaymentTransactionStatus;
use App\Models\Donation;
use App\Models\PaymentTransaction;
use App\Models\Program;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class RetryDonationPayment
{
    use InitiatesPaymentTransaction;

    public function __construct(
        private readonly PaymentGatewayContract $gateway,
        private readonly ProcessPaymentCallback $processCallback,
    ) {}

    /**
     * Safely retry a payment for a donation that hasn't been paid yet.
     *
     * - A donation that's already Paid is never touched — its existing
     *   completed transaction is returned as-is, so a retry can never
     *   duplicate a completed donation.
     * - A transaction still in flight is first checked with the gateway: it
     *   may have been paid (never charge again) or have expired (start anew).
     *   If it is open its checkout is reused; if it never reached the gateway
     *   the same invoice is sent again, which the gateway treats as one order.
     * - Otherwise (Failed/Cancelled) a fresh transaction is created, per
     *   gateway rules that require a new invoice number per attempt.
     * - A cancelled admin-recorded payment is never turned into a charge.
     */
    public function handle(Donation $donation): PaymentTransaction
    {
        $donation->refresh();
        if (in_array($donation->status, [DonationStatus::Paid, DonationStatus::Refunded], true)) {
            return $donation->paymentTransactions()
                ->where('status', PaymentTransactionStatus::Completed)
                ->latest()
                ->firstOrFail();
        }

        if ($donation->isManualPayment()) {
            throw ValidationException::withMessages(['donation' => __('admin.manual_payment.cancelled_notice')]);
        }

        $latest = $donation->paymentTransactions()->latest('id')->first();

        if ($latest && ! $latest->status->isTerminal()) {
            $latest = $this->resume($donation, $latest);

            if (! in_array($latest->status, [PaymentTransactionStatus::Failed, PaymentTransactionStatus::Cancelled], true)) {
                return $latest;
            }
        }

        if ($donation->program_id && ! Program::published()->acceptingDonations()->whereKey($donation->program_id)->exists()) {
            throw ValidationException::withMessages(['program_id' => __('programs.donations_closed')]);
        }

        return $this->createAndInitiateTransaction($donation, $this->gateway, $this->processCallback);
    }

    private function resume(Donation $donation, PaymentTransaction $transaction): PaymentTransaction
    {
        try {
            $this->processCallback->handle($transaction, $this->gateway->verify($transaction, []));
        } catch (Throwable $exception) {
            // Unknown at the gateway (404) or unreachable; the open attempt is kept.
            Log::warning('payment_transaction.resume_check_failed', ['transaction_id' => $transaction->id, 'exception_class' => $exception::class]);
        }

        $transaction->refresh();

        return $transaction->status->isTerminal() || $transaction->checkout_url
            ? $transaction
            : $this->initiateTransaction($donation, $transaction, $this->gateway, $this->processCallback);
    }
}

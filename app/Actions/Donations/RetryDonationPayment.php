<?php

namespace App\Actions\Donations;

use App\Actions\Donations\Concerns\InitiatesPaymentTransaction;
use App\Contracts\PaymentGatewayContract;
use App\Enums\DonationStatus;
use App\Enums\PaymentTransactionStatus;
use App\Models\Donation;
use App\Models\PaymentTransaction;
use App\Models\Program;
use Illuminate\Validation\ValidationException;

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
     * - A transaction still in flight (Initiated/Pending — no callback
     *   received yet) is reused rather than abandoned.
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
            return $latest;
        }

        if ($donation->program_id && ! Program::published()->acceptingDonations()->whereKey($donation->program_id)->exists()) {
            throw ValidationException::withMessages(['program_id' => __('programs.donations_closed')]);
        }

        return $this->createAndInitiateTransaction($donation, $this->gateway, $this->processCallback);
    }
}

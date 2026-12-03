<?php

namespace App\Actions\Donations;

use App\Actions\Donations\Concerns\InitiatesPaymentTransaction;
use App\Contracts\PaymentGatewayContract;
use App\Models\Donation;

class InitiateGuestDonationPayment
{
    use InitiatesPaymentTransaction;

    public function __construct(
        private readonly SubmitPublicDonation $submitDonation,
        private readonly PaymentGatewayContract $gateway,
        private readonly ProcessPaymentCallback $processCallback,
    ) {}

    /**
     * Create the donation + a payment transaction for it, then hand off to
     * the gateway. The current (stub) gateway settles synchronously, so this
     * also runs verification and marks the donation paid before returning —
     * a real, redirect-based gateway would instead leave the transaction
     * Pending here and let the callback route finish the job later.
     */
    public function handle(array $data): Donation
    {
        $donation = $this->submitDonation->handle($data);

        $this->createAndInitiateTransaction($donation, $this->gateway, $this->processCallback);

        return $donation->fresh();
    }
}

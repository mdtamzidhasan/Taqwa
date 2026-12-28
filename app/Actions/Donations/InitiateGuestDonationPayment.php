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

    /** Create a pending donation and its hosted-checkout attempt. */
    public function handle(array $data): Donation
    {
        $donation = $this->submitDonation->handle($data);

        $this->createAndInitiateTransaction($donation, $this->gateway, $this->processCallback);

        return $donation->fresh();
    }
}

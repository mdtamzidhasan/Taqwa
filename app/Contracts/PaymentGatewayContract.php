<?php

namespace App\Contracts;

use App\Models\Donation;
use App\Models\PaymentTransaction;
use App\Services\Payments\PaymentInitiationResult;
use App\Services\Payments\PaymentVerificationResult;

/** Hosted checkout and authoritative server-side payment verification. */
interface PaymentGatewayContract
{
    /**
     * Start a payment for the given transaction and report how to get the
     * donor to the gateway's checkout (a redirect URL for hosted-checkout
     * gateways; null for a gateway that settles synchronously).
     */
    public function initiate(Donation $donation, PaymentTransaction $transaction): PaymentInitiationResult;

    /**
     * Determine the authoritative outcome of a transaction. Implementations
     * must derive the paid amount from the gateway's own record (a
     * query/verify API call), never from $callbackPayload directly — that
     * payload is client-influenced and is only a hint about which
     * transaction to check and what happened.
     *
     * @param  array<string, mixed>  $callbackPayload
     */
    public function verify(PaymentTransaction $transaction, array $callbackPayload): PaymentVerificationResult;
}

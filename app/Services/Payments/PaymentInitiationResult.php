<?php

namespace App\Services\Payments;

final class PaymentInitiationResult
{
    /**
     * @param  array<string, mixed>  $requestPayload  What was sent to the gateway (never includes secrets).
     * @param  array<string, mixed>  $responsePayload  What the gateway sent back.
     */
    public function __construct(
        public readonly ?string $redirectUrl,
        public readonly ?string $gatewayPaymentId,
        public readonly array $requestPayload = [],
        public readonly array $responsePayload = [],
    ) {}
}

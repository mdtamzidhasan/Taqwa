<?php

namespace App\Services\Payments;

use App\Enums\PaymentTransactionStatus;

final class PaymentVerificationResult
{
    /**
     * @param  string|null  $amount  The amount the GATEWAY says was paid, derived from the gateway's own
     *                               authoritative record (e.g. a query-payment API call) — never from
     *                               client-supplied callback parameters. Null when not applicable
     *                               (failed/cancelled outcomes carry no paid amount).
     * @param  array<string, mixed>  $rawPayload  Sanitized copy of what the gateway told us, for the audit trail.
     */
    public function __construct(
        public readonly PaymentTransactionStatus $status,
        public readonly ?string $transactionId = null,
        public readonly ?string $amount = null,
        public readonly ?string $payerReference = null,
        public readonly ?string $failureCode = null,
        public readonly ?string $failureMessage = null,
        public readonly array $rawPayload = [],
        public readonly ?string $currency = null,
    ) {}
}

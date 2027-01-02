<?php

namespace App\Actions\Donations;

use App\Actions\Donations\Concerns\IssuesDonationReceipt;
use App\Enums\DonationSource;
use App\Enums\DonationStatus;
use App\Enums\PaymentGateway;
use App\Enums\PaymentIntent;
use App\Enums\PaymentTransactionStatus;
use App\Models\Donation;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Support\SequentialCodeGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class RecordManualPayment
{
    use IssuesDonationReceipt;

    public function __construct(private readonly SubmitPublicDonation $submitDonation) {}

    /**
     * Record money an administrator received outside the payment gateway as a
     * paid donation of the member. Nothing is charged.
     *
     * Submitting the same form twice returns the donation already recorded
     * (wasRecentlyCreated is then false); the unique settlement_reference
     * guarantees this even for simultaneous requests.
     *
     * @param  array<string, mixed>  $data  Validated StoreManualPaymentRequest input.
     */
    public function handle(User $member, User $admin, array $data): Donation
    {
        $settlementReference = $this->settlementReference($member, $data);

        if ($existing = $this->findRecorded($settlementReference)) {
            return $existing;
        }

        try {
            return DB::transaction(fn () => $this->record($member, $admin, $data, $settlementReference), 5);
        } catch (UniqueConstraintViolationException $exception) {
            return $this->findRecorded($settlementReference) ?? throw $exception;
        }
    }

    protected function record(User $member, User $admin, array $data, string $settlementReference): Donation
    {
        $donation = $this->submitDonation->handle([
            'user_id' => $member->id,
            'source' => DonationSource::Admin,
            'donation_category_id' => $data['donation_category_id'],
            'amount' => $data['amount'],
            'donation_month' => isset($data['donation_month']) ? (int) substr($data['donation_month'], 5, 2) : null,
            'donation_year' => isset($data['donation_month']) ? (int) substr($data['donation_month'], 0, 4) : null,
            'donor_name' => $member->name,
            'donor_phone' => $member->phone,
            'donor_email' => $member->email,
            'donor_address' => $member->memberProfile?->present_address,
        ]);

        $donation->forceFill([
            'status' => DonationStatus::Paid,
            'paid_at' => CarbonImmutable::createFromFormat('!Y-m-d', $data['paid_on']),
            'payment_method' => $data['payment_method'],
            'metadata' => filled($data['note'] ?? null) ? ['note' => $data['note']] : null,
        ])->save();

        $transaction = new PaymentTransaction;
        $transaction->forceFill([
            'donation_id' => $donation->id,
            'gateway' => PaymentGateway::Manual,
            'merchant_invoice_number' => SequentialCodeGenerator::generate(
                PaymentTransaction::class,
                'INV',
                'merchant_invoice_number',
                fn ($query) => $query->whereYear('created_at', now()->year),
            ),
            'transaction_id' => $data['reference'] ?? null,
            'settlement_reference' => $settlementReference,
            'customer_mobile' => $member->phone,
            'amount' => $donation->amount,
            'currency' => $donation->currency,
            'intent' => PaymentIntent::Payment,
            'status' => PaymentTransactionStatus::Completed,
            'initiated_at' => now(),
            'completed_at' => now(),
        ])->save();

        $this->issueReceipt($donation, $transaction, $admin->id);

        AuditLogger::log('donation.manual_payment_recorded', $donation, $admin->id, [], [
            'donation_number' => $donation->donation_number,
            'member' => $member->name,
            'amount' => (string) $donation->amount,
            'payment_method' => $data['payment_method'],
            'donation_month' => $data['donation_month'] ?? null,
            'paid_on' => $data['paid_on'],
            'reference' => $data['reference'] ?? null,
        ]);

        return $donation;
    }

    /** Includes the form values, so going back and changing the form records a new payment. */
    protected function settlementReference(User $member, array $data): string
    {
        ksort($data);

        return hash('sha256', 'manual:'.$member->id.':'.json_encode($data, JSON_THROW_ON_ERROR));
    }

    protected function findRecorded(string $settlementReference): ?Donation
    {
        return PaymentTransaction::where('settlement_reference', $settlementReference)->first()?->donation;
    }
}

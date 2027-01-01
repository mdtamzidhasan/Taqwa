<?php

namespace App\Actions\Donations;

use App\Enums\DonationStatus;
use App\Enums\PaymentTransactionStatus;
use App\Models\Donation;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

class CancelManualPayment
{
    /**
     * Cancel a payment an administrator recorded by mistake. The donation is
     * kept, marked cancelled, so the history stays complete. Returns false
     * when it was not a paid manual payment (e.g. already cancelled).
     */
    public function handle(Donation $donation, User $admin, string $reason): bool
    {
        return DB::transaction(function () use ($donation, $admin, $reason) {
            $locked = Donation::whereKey($donation->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isManualPayment() || $locked->status !== DonationStatus::Paid) {
                return false;
            }

            $locked->forceFill([
                'status' => DonationStatus::Cancelled,
                'metadata' => array_merge($locked->metadata ?? [], ['cancellation' => [
                    'reason' => $reason,
                    'cancelled_by' => $admin->name,
                    'cancelled_by_id' => $admin->id,
                    'cancelled_at' => now()->toIso8601String(),
                ]]),
            ])->save();

            $locked->paymentTransactions()->update(['status' => PaymentTransactionStatus::Cancelled->value]);

            AuditLogger::log('donation.manual_payment_cancelled', $locked, $admin->id,
                ['status' => DonationStatus::Paid->value],
                [
                    'status' => DonationStatus::Cancelled->value,
                    'donation_number' => $locked->donation_number,
                    'amount' => (string) $locked->amount,
                    'reason' => $reason,
                ],
            );

            return true;
        }, 5);
    }
}

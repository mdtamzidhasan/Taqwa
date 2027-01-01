<?php

namespace App\Actions\Donations\Concerns;

use App\Models\Donation;
use App\Models\DonationReceipt;
use App\Models\PaymentTransaction;
use App\Notifications\DonationReceiptReady;
use App\Support\SequentialCodeGenerator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Throwable;

trait IssuesDonationReceipt
{
    protected function issueReceipt(Donation $donation, PaymentTransaction $transaction, ?int $generatedBy = null): void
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
            'generated_by' => $generatedBy,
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
                'exception_class' => $exception::class,
            ]);
        }
    }
}

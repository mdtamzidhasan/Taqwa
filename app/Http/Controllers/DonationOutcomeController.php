<?php

namespace App\Http\Controllers;

use App\Actions\Donations\RetryDonationPayment;
use App\Enums\DonationStatus;
use App\Models\Donation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class DonationOutcomeController extends Controller
{
    /**
     * Guest-accessible status/receipt page. Access is gated by the route's
     * signature rather than authentication — only someone holding the exact
     * link (from the post-payment redirect or the emailed receipt) can view
     * it, since a donation carries the donor's phone/email/amount.
     */
    public function show(Donation $donation): View
    {
        $donation->load('donationCategory');
        $transaction = $donation->paymentTransactions()->latest()->first();

        return view('public.donations.outcome', [
            'donation' => $donation,
            'transaction' => $transaction,
            'retryUrl' => URL::signedRoute('donations.retry', $donation),
        ]);
    }

    public function retry(Donation $donation, RetryDonationPayment $action): RedirectResponse
    {
        if ($donation->status !== DonationStatus::Paid) {
            $transaction = $action->handle($donation);
            if ($transaction->checkout_url && ! $transaction->status->isTerminal()) {
                return redirect()->away($transaction->checkout_url, 303);
            }
        }

        return redirect()->to(URL::signedRoute('donations.outcome', $donation));
    }
}

<?php

namespace App\Http\Controllers;

use App\Actions\Donations\InitiateGuestDonationPayment;
use App\Enums\DonationSource;
use App\Http\Requests\Programs\StoreProgramDonationRequest;
use App\Models\Program;
use Illuminate\Support\Facades\URL;

class ProgramDonationController extends Controller
{
    public function store(StoreProgramDonationRequest $request, InitiateGuestDonationPayment $action)
    {
        $data = $request->validated();
        $program = Program::published()->acceptingDonations()->with('donationCategory')->findOrFail($data['program_id']);
        $user = $request->user();
        $donation = $action->handle([
            'program_id' => $program->id, 'program_title_en' => $program->title_en, 'program_title_bn' => $program->title_bn,
            'donation_category_id' => $program->donation_category_id,
            'user_id' => $user?->id, 'source' => $user ? DonationSource::Member : DonationSource::Public,
            'donor_name' => $user ? $user->name : $data['donor_name'],
            'donor_phone' => $user ? $user->phone : $data['donor_phone'],
            'donor_email' => $user?->email, 'amount' => $data['amount'],
        ]);
        $transaction = $donation->paymentTransactions()->latest('id')->first();
        if ($transaction?->checkout_url && ! $transaction->status->isTerminal()) {
            return redirect()->away($transaction->checkout_url, 303);
        }

        return $user ? redirect()->route('dashboard.donations.show', $donation) : redirect()->to(URL::signedRoute('donations.outcome', $donation));
    }
}

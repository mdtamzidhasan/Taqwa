<?php

namespace App\Http\Controllers;

use App\Actions\Donations\InitiateGuestDonationPayment;
use App\Enums\DonationSource;
use App\Enums\DonationStatus;
use App\Http\Requests\StoreMemberDonationRequest;
use App\Models\DonationCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Donation page inside the member and admin dashboards. The public /donate
 * page (for guests) is unchanged; here the donor details are taken from the
 * logged-in user's account so only the donation itself has to be entered.
 */
class MemberDonationController extends Controller
{
    public function create(Request $request): View
    {
        $user = $request->user()->loadMissing('memberProfile');
        $isAdmin = $request->routeIs('admin.*');

        $categories = DonationCategory::query()
            ->active()
            ->where('accepts_public_donations', true)
            ->orderBy('sort_order')
            ->get();

        $defaultSuggestedAmounts = [100, 500, 1000, 2000];

        return view('donations.create', [
            'layout' => $isAdmin ? 'admin-layout' : 'app-layout',
            'storeRoute' => $isAdmin ? 'admin.donate.store' : 'dashboard.donate.store',
            'user' => $user,
            'months' => StoreMemberDonationRequest::selectableMonths($user),
            'paidMonths' => $user->paidDonationMonths(),
            'categories' => $categories,
            'suggestedAmountsByCategory' => $categories->mapWithKeys(fn ($category) => [
                $category->id => filled($category->suggested_amounts) ? $category->suggested_amounts : $defaultSuggestedAmounts,
            ]),
            'defaultSuggestedAmounts' => $defaultSuggestedAmounts,
            'lastDonation' => $user->donations()->with('donationCategory')->latest()->latest('id')->first(),
        ]);
    }

    public function store(StoreMemberDonationRequest $request, InitiateGuestDonationPayment $action): RedirectResponse
    {
        $user = $request->user()->loadMissing('memberProfile');
        $data = $request->validated();

        $donation = $action->handle([
            'user_id' => $user->id,
            'source' => DonationSource::Member,
            'donation_category_id' => $data['donation_category_id'],
            'amount' => $data['amount'],
            'donation_month' => (int) substr($data['donation_month'], 5, 2),
            'donation_year' => (int) substr($data['donation_month'], 0, 4),
            'donor_message' => $data['donor_message'] ?? null,
            'is_anonymous' => $data['is_anonymous'] ?? false,
            'donor_name' => $user->name,
            'donor_phone' => $user->phone,
            'donor_email' => $user->email,
            'donor_address' => $user->memberProfile?->present_address,
        ]);

        $transaction = $donation->paymentTransactions()->latest('id')->first();
        if ($transaction?->checkout_url && ! $transaction->status->isTerminal()) {
            return redirect()->away($transaction->checkout_url, 303);
        }

        // Checkout could not be opened: this page explains it and lets them continue or retry.
        if ($donation->status !== DonationStatus::Paid) {
            return redirect()->route('dashboard.donations.show', $donation);
        }

        return redirect()
            ->route($request->routeIs('admin.*') ? 'admin.donate' : 'dashboard.donate')
            ->with('donation', [
                'number' => $donation->donation_number,
                'status' => $donation->status->value,
                'receipt_url' => $request->routeIs('admin.*') && $user->can('donation.view')
                    ? route('admin.donations.show', $donation)
                    : route('dashboard.donations.show', $donation),
            ]);
    }
}

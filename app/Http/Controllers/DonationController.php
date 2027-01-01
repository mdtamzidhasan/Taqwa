<?php

namespace App\Http\Controllers;

use App\Actions\Donations\InitiateGuestDonationPayment;
use App\Contracts\BotProtector;
use App\Enums\DonationSource;
use App\Http\Requests\Public\StorePublicDonationRequest;
use App\Http\Requests\Public\StoreQuickDonationRequest;
use App\Models\Donation;
use App\Models\DonationCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class DonationController extends Controller
{
    public function create(Request $request, BotProtector $botProtector): View
    {
        $categories = DonationCategory::query()
            ->active()
            ->where('accepts_public_donations', true)
            ->orderBy('sort_order')
            ->get();

        $defaultSuggestedAmounts = [100, 500, 1000, 2000];

        return view('public.donations.create', [
            'categories' => $categories,
            'suggestedAmountsByCategory' => $categories->mapWithKeys(fn ($category) => [
                $category->id => filled($category->suggested_amounts) ? $category->suggested_amounts : $defaultSuggestedAmounts,
            ]),
            'defaultSuggestedAmounts' => $defaultSuggestedAmounts,
            'selectedCategoryId' => $request->integer('category_id') ?: null,
            'selectedAmount' => $request->integer('amount') ?: null,
            'honeypotField' => $botProtector->honeypotFieldName(),
            'renderedAtToken' => method_exists($botProtector, 'renderedAtToken')
                ? $botProtector->renderedAtToken()
                : null,
            'timestampField' => method_exists($botProtector, 'timestampFieldName')
                ? $botProtector->timestampFieldName()
                : 'form_rendered_at',
        ]);
    }

    public function store(StorePublicDonationRequest $request, InitiateGuestDonationPayment $action): RedirectResponse
    {
        $donation = $action->handle($this->memberFields($request) + $request->validated());

        $transaction = $donation->paymentTransactions()->latest('id')->first();
        if ($transaction?->checkout_url && ! $transaction->status->isTerminal()) {
            return redirect()->away($transaction->checkout_url, 303);
        }

        return redirect()->to(URL::signedRoute('donations.outcome', $donation));
    }

    /** Start hosted checkout directly from the homepage donation form. */
    public function quickStore(StoreQuickDonationRequest $request, InitiateGuestDonationPayment $action): RedirectResponse
    {
        $data = $request->validated();
        $isEmail = $request->contactIsEmail();

        $donation = $action->handle($this->memberFields($request) + [
            'donation_category_id' => $data['donation_category_id'],
            'donor_name' => $request->user()?->name ?? __('public.home.quick_donor_placeholder_name'),
            'donor_phone' => $isEmail ? null : $request->contactAsPhone(),
            'donor_email' => $isEmail ? $data['contact'] : null,
            'amount' => $data['amount'],
        ]);

        $transaction = $donation->paymentTransactions()->latest('id')->first();
        if ($transaction?->checkout_url && ! $transaction->status->isTerminal()) {
            return redirect()->away($transaction->checkout_url, 303);
        }

        return redirect()->to(URL::signedRoute('donations.outcome', $donation));
    }

    /** A signed-in member using the public forms still gets the donation in their own history. */
    private function memberFields(Request $request): array
    {
        return $request->user() ? ['user_id' => $request->user()->id, 'source' => DonationSource::Member] : [];
    }

    public function success(Donation $donation): View
    {
        return view('public.donations.success', [
            'donation' => $donation,
        ]);
    }
}

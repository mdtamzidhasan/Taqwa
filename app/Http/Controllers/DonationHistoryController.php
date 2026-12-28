<?php

namespace App\Http\Controllers;

use App\Actions\Donations\RetryDonationPayment;
use App\Enums\DonationStatus;
use App\Models\Donation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * A logged-in user's own full donation history (member dashboard).
 */
class DonationHistoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('donations.history', [
            'donations' => $user->donations()
                ->with('donationCategory')
                ->latest()->latest('id')
                ->paginate(15),
            'totalPaid' => $user->donations()->where('status', DonationStatus::Paid)->sum('amount'),
            'paidCount' => $user->donations()->where('status', DonationStatus::Paid)->count(),
        ]);
    }

    /**
     * Printable statement of every paid donation in one calendar year (by
     * payment date), e.g. for personal records or Zakat calculation.
     */
    public function statement(Request $request): View
    {
        $user = $request->user()->loadMissing('memberProfile');

        $years = $user->donations()
            ->where('status', DonationStatus::Paid)
            ->whereNotNull('paid_at')
            ->pluck('paid_at')
            ->map(fn ($paidAt) => $paidAt->year)
            ->push(now()->year)
            ->unique()
            ->sortDesc()
            ->values();

        $year = (int) $request->query('year', $years->first());
        abort_unless($years->contains($year), 404);

        $donations = $user->donations()
            ->with(['donationCategory', 'receipt'])
            ->where('status', DonationStatus::Paid)
            ->whereYear('paid_at', $year)
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();

        return view('donations.statement', [
            'user' => $user,
            'year' => $year,
            'years' => $years,
            'donations' => $donations,
            'total' => (float) $donations->sum('amount'),
            'byFund' => $donations
                ->groupBy(fn ($donation) => $donation->donationCategory?->trans('name') ?? __('Other'))
                ->map(fn ($group) => (float) $group->sum('amount'))
                ->sortDesc(),
        ]);
    }

    /**
     * Detail + printable receipt for one of the user's own donations.
     */
    public function show(Request $request, Donation $donation): View
    {
        $this->ensureOwnedBy($request, $donation);

        $donation->load(['donationCategory', 'receipt']);
        $transaction = $donation->paymentTransactions()->latest()->latest('id')->first();

        return view('donations.show', [
            'donation' => $donation,
            'transaction' => $transaction,
        ]);
    }

    /**
     * Retry the payment of an unpaid donation. RetryDonationPayment never
     * touches a donation that is already paid.
     */
    public function retry(Request $request, Donation $donation, RetryDonationPayment $action): RedirectResponse
    {
        $this->ensureOwnedBy($request, $donation);

        if ($donation->status !== DonationStatus::Paid) {
            $transaction = $action->handle($donation);
            if ($transaction->checkout_url && ! $transaction->status->isTerminal()) {
                return redirect()->away($transaction->checkout_url, 303);
            }
        }

        return redirect()->route('dashboard.donations.show', $donation);
    }

    protected function ensureOwnedBy(Request $request, Donation $donation): void
    {
        // 404 rather than 403 so donation numbers of other people are not confirmed to exist.
        abort_unless($donation->user_id === $request->user()->id, 404);
    }
}

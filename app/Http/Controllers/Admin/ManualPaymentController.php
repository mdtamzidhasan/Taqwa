<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Donations\CancelManualPayment;
use App\Actions\Donations\RecordManualPayment;
use App\Enums\ManualPaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelManualPaymentRequest;
use App\Http\Requests\Admin\StoreManualPaymentRequest;
use App\Http\Requests\StoreMemberDonationRequest;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Lets an administrator record a payment received outside the gateway (cash,
 * bank, mobile banking) for a member: first find the member, then the form.
 */
class ManualPaymentController extends Controller
{
    public function create(Request $request): View
    {
        Gate::authorize('payment.record');

        $filters = $request->validate([
            'user' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $member = isset($filters['user']) ? User::findOrFail($filters['user']) : null;
        $search = $filters['search'] ?? null;

        return view('admin.donations.manual-payment', [
            'member' => $member,
            'search' => $search,
            'results' => ! $member && filled($search) ? $this->search($search) : null,
            'categories' => $member ? DonationCategory::active()->where('accepts_public_donations', true)->orderBy('sort_order')->get() : collect(),
            'months' => $member ? StoreMemberDonationRequest::selectableMonths($member) : collect(),
            'paidMonths' => $member?->paidDonationMonths() ?? [],
            'methods' => ManualPaymentMethod::cases(),
        ]);
    }

    public function store(StoreManualPaymentRequest $request, RecordManualPayment $action): RedirectResponse
    {
        $member = User::with('memberProfile')->findOrFail($request->validated('user_id'));
        $donation = $action->handle($member, $request->user(), $request->validated());

        $message = $donation->wasRecentlyCreated
            ? __('admin.manual_payment.recorded', ['number' => $donation->donation_number, 'name' => $member->name])
            : __('admin.manual_payment.already_recorded', ['number' => $donation->donation_number]);

        return ($request->user()->can('donation.view')
            ? redirect()->route('admin.donations.show', $donation)
            : redirect()->route('admin.manual-payments.create')
        )->with('status', $message);
    }

    public function cancel(CancelManualPaymentRequest $request, Donation $donation, CancelManualPayment $action): RedirectResponse
    {
        abort_unless($donation->isManualPayment(), 404);

        $cancelled = $action->handle($donation, $request->user(), $request->validated('cancellation_reason'));

        return ($request->user()->can('donation.view')
            ? redirect()->route('admin.donations.show', $donation)
            : redirect()->route('admin.manual-payments.create')
        )->with('status', __($cancelled ? 'admin.manual_payment.cancelled' : 'admin.manual_payment.already_cancelled', ['number' => $donation->donation_number]));
    }

    protected function search(string $search)
    {
        return User::query()
            ->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('member_code', 'like', "%{$search}%"))
            ->orderBy('name')
            ->limit(20)
            ->get();
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DonationStatus;
use App\Http\Controllers\Controller;
use App\Models\Donation;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Enum;

/**
 * Donation history of every donor (members and public guests), filterable
 * by donor name, month and amount range.
 */
class DonationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('donation.view');

        $filters = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'month' => ['nullable', 'date_format:Y-m'],
            'min_amount' => ['nullable', 'numeric', 'min:0'],
            'max_amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', new Enum(DonationStatus::class)],
        ]);

        $query = $this->filtered(Donation::query(), $filters);

        return view('admin.donations.index', [
            'donations' => (clone $query)->with(['donationCategory', 'user'])->latest()->latest('id')->paginate(20)->withQueryString(),
            'totalCount' => (clone $query)->count(),
            'totalPaid' => (clone $query)->where('status', DonationStatus::Paid)->sum('amount'),
            'filters' => $filters,
            'statuses' => DonationStatus::cases(),
        ]);
    }

    public function show(Donation $donation): View
    {
        Gate::authorize('donation.view');

        $donation->load(['donationCategory', 'user', 'receipt.generatedBy']);

        return view('admin.donations.show', [
            'donation' => $donation,
            'transactions' => $donation->paymentTransactions()->latest()->latest('id')->get(),
        ]);
    }

    protected function filtered(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['name'] ?? null, function (Builder $query, string $name) {
                $query->where(function (Builder $query) use ($name) {
                    $query->where('donor_name', 'like', "%{$name}%")
                        ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', "%{$name}%"));
                });
            })
            ->when($filters['month'] ?? null, function (Builder $query, string $month) {
                $start = CarbonImmutable::createFromFormat('!Y-m', $month);
                $query->whereBetween('created_at', [$start, $start->endOfMonth()]);
            })
            ->when(isset($filters['min_amount']), fn (Builder $query) => $query->where('amount', '>=', $filters['min_amount']))
            ->when(isset($filters['max_amount']), fn (Builder $query) => $query->where('amount', '<=', $filters['max_amount']))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status));
    }
}

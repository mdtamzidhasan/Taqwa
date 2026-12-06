<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContactMessageStatus;
use App\Enums\ContentStatus;
use App\Enums\DonationStatus;
use App\Enums\MemberApplicationStatus;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Donation;
use App\Models\MemberApplication;
use App\Models\NewsPost;
use App\Models\Program;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/**
 * Admin home: headline numbers, a "needs attention" to-do list and recent
 * donations. Every section is shown only to admins holding the matching
 * permission (e.g. a Content Manager never sees donation amounts).
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $canDonations = $user->can('donation.view');
        $canApplications = $user->can('member-application.view');
        $canUsers = $user->can('user.view');

        return view('admin.dashboard', [
            'stats' => $this->stats($canDonations, $canApplications, $canUsers),
            'attention' => $this->attention($user),
            'recentDonations' => $canDonations
                ? Donation::query()->with(['donationCategory', 'user'])->latest()->latest('id')->limit(8)->get()
                : null,
            'monthlyTrend' => $canDonations ? $this->monthlyTrend() : null,
            'byFund' => $canDonations ? $this->byFund() : null,
            'topDonors' => $canDonations ? [
                'month' => $this->topDonors(now()->startOfMonth()),
                'year' => $this->topDonors(now()->startOfYear()),
            ] : null,
            'yearly' => $canDonations ? $this->yearlyComparison() : null,
        ]);
    }

    /**
     * Paid donations per calendar month (by payment date) for the last 12
     * months, oldest first, including months with nothing paid.
     *
     * @return list<array{key: string, month: CarbonImmutable, amount: float, count: int, current: bool}>
     */
    protected function monthlyTrend(): array
    {
        $start = CarbonImmutable::now()->startOfMonth()->subMonths(11);

        $paid = Donation::query()
            ->where('status', DonationStatus::Paid)
            ->where('paid_at', '>=', $start)
            ->get(['amount', 'paid_at'])
            ->groupBy(fn (Donation $donation) => $donation->paid_at->format('Y-m'));

        return collect(range(0, 11))->map(function (int $offset) use ($start, $paid) {
            $month = $start->addMonths($offset);
            $rows = $paid->get($month->format('Y-m'), collect());

            return [
                'key' => $month->format('Y-m'),
                'month' => $month,
                'amount' => (float) $rows->sum('amount'),
                'count' => $rows->count(),
                'current' => $offset === 11,
            ];
        })->all();
    }

    /**
     * Paid donations per fund for the current calendar year, largest first.
     *
     * @return list<array{name: string, amount: float, count: int, share: float}>
     */
    protected function byFund(): array
    {
        $rows = Donation::query()
            ->with('donationCategory')
            ->where('status', DonationStatus::Paid)
            ->where('paid_at', '>=', now()->startOfYear())
            ->get(['amount', 'donation_category_id'])
            ->groupBy('donation_category_id');

        $total = (float) $rows->flatten()->sum('amount');

        return $rows->map(fn ($donations) => [
            'name' => $donations->first()->donationCategory?->trans('name') ?? __('Other'),
            'amount' => (float) $donations->sum('amount'),
            'count' => $donations->count(),
            'share' => $total > 0 ? round($donations->sum('amount') / $total * 100, 1) : 0.0,
        ])->sortByDesc('amount')->values()->all();
    }

    /**
     * Biggest donors since $from (paid donations). Logged-in members are grouped
     * by account, guests by phone number. Admins see real names; anonymous
     * donors are flagged so they are never thanked publicly by mistake.
     *
     * @return list<array{name: string, phone: ?string, user: ?User, amount: float, count: int, anonymous: bool}>
     */
    protected function topDonors(\DateTimeInterface $from, int $limit = 5): array
    {
        return Donation::query()
            ->with('user')
            ->where('status', DonationStatus::Paid)
            ->where('paid_at', '>=', $from)
            ->get(['user_id', 'donor_name', 'donor_phone', 'amount', 'is_anonymous'])
            ->groupBy(fn (Donation $donation) => $donation->user_id ? 'user:'.$donation->user_id : 'phone:'.($donation->donor_phone ?: $donation->donor_name))
            ->map(function ($donations) {
                $first = $donations->first();

                return [
                    'name' => $first->user?->name ?? $first->donor_name,
                    'phone' => $first->user?->phone ?? $first->donor_phone,
                    'user' => $first->user,
                    'amount' => (float) $donations->sum('amount'),
                    'count' => $donations->count(),
                    'anonymous' => $donations->contains('is_anonymous', true),
                ];
            })
            ->sortByDesc('amount')
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * This year vs last year, month by month (by payment date), plus a fair
     * year-to-date comparison (same calendar span in both years).
     */
    protected function yearlyComparison(): array
    {
        $now = CarbonImmutable::now();
        $thisYear = $now->year;
        $lastYear = $thisYear - 1;

        $paid = Donation::query()
            ->where('status', DonationStatus::Paid)
            ->where('paid_at', '>=', CarbonImmutable::create($lastYear, 1, 1))
            ->get(['amount', 'paid_at']);

        $monthly = fn (int $year) => collect(range(1, 12))->map(fn (int $month) => (float) $paid
            ->filter(fn (Donation $donation) => $donation->paid_at->year === $year && $donation->paid_at->month === $month)
            ->sum('amount'))->all();

        $ytd = (float) $paid->filter(fn (Donation $donation) => $donation->paid_at->year === $thisYear)->sum('amount');
        $lastYtd = (float) $paid->filter(fn (Donation $donation) => $donation->paid_at->year === $lastYear
            && $donation->paid_at->lessThanOrEqualTo($now->subYear()))->sum('amount');

        return [
            'this_year' => $thisYear,
            'last_year' => $lastYear,
            'months' => collect(range(1, 12))->map(fn (int $month) => CarbonImmutable::create($thisYear, $month, 1))->all(),
            'this' => $monthly($thisYear),
            'last' => $monthly($lastYear),
            'current_month' => $now->month,
            'ytd' => $ytd,
            'last_ytd' => $lastYtd,
            'ytd_change' => $lastYtd > 0 ? round(($ytd - $lastYtd) / $lastYtd * 100) : null,
            'last_year_total' => array_sum($monthly($lastYear)),
        ];
    }

    /**
     * Headline cards. Money is counted from paid donations only.
     */
    protected function stats(bool $canDonations, bool $canApplications, bool $canUsers): array
    {
        $stats = [];

        if ($canDonations) {
            $paid = fn () => Donation::query()->where('status', DonationStatus::Paid);

            $thisMonth = (float) $paid()->whereBetween('paid_at', [now()->startOfMonth(), now()])->sum('amount');
            $lastMonth = (float) $paid()->whereBetween('paid_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()])->sum('amount');

            $stats['month'] = [
                'amount' => $thisMonth,
                'change' => $lastMonth > 0 ? round(($thisMonth - $lastMonth) / $lastMonth * 100) : null,
            ];
            $stats['today'] = [
                'amount' => (float) $paid()->whereDate('paid_at', today())->sum('amount'),
                'count' => $paid()->whereDate('paid_at', today())->count(),
            ];
        }

        if ($canUsers) {
            // A member is an account created from an approved membership application.
            $members = fn () => User::query()->whereHas('memberProfile');

            $stats['members'] = [
                'active' => $members()->where('status', UserStatus::Active)->count(),
                'new_this_month' => $members()->where('approved_at', '>=', now()->startOfMonth())->count(),
            ];
        }

        if ($canApplications) {
            $stats['applications'] = MemberApplication::query()->reviewable()->count();
        }

        return $stats;
    }

    /**
     * The admin's to-do list. Items with a zero count are dropped, so an empty
     * list means everything is done.
     */
    protected function attention(User $user): array
    {
        $items = [];
        $since = now()->subDays(7);

        if ($user->can('member-application.view')) {
            $items[] = [
                'icon' => 'applications',
                'label' => __('New membership applications'),
                'count' => MemberApplication::query()->where('status', MemberApplicationStatus::Pending)->count(),
                'url' => route('admin.member-applications.index', ['status' => MemberApplicationStatus::Pending->value]),
            ];
            $items[] = [
                'icon' => 'applications',
                'label' => __('Membership applications under review'),
                'count' => MemberApplication::query()->where('status', MemberApplicationStatus::UnderReview)->count(),
                'url' => route('admin.member-applications.index', ['status' => MemberApplicationStatus::UnderReview->value]),
            ];
        }

        if ($user->can('donation.view')) {
            $items[] = [
                'icon' => 'donations',
                'label' => __('Failed payments in the last 7 days'),
                'count' => Donation::query()->where('status', DonationStatus::Failed)->where('created_at', '>=', $since)->count(),
                'url' => route('admin.donations.index', ['status' => DonationStatus::Failed->value]),
                'danger' => true,
            ];
            $items[] = [
                'icon' => 'history',
                'label' => __('Payments still pending in the last 7 days'),
                'count' => Donation::query()->where('status', DonationStatus::Pending)->where('created_at', '>=', $since)->count(),
                'url' => route('admin.donations.index', ['status' => DonationStatus::Pending->value]),
            ];
        }

        if ($user->can('contact-message.view')) {
            $items[] = [
                'icon' => 'envelope',
                'label' => __('New contact messages'),
                'count' => ContactMessage::query()->where('status', ContactMessageStatus::New)->count(),
                'url' => Route::has('admin.contact-messages.index') ? route('admin.contact-messages.index') : null,
            ];
        }

        if ($user->can('news.approve')) {
            $items[] = [
                'icon' => 'news',
                'label' => __('News stories waiting for approval'),
                'count' => NewsPost::query()->where('status', ContentStatus::PendingReview)->count(),
                'url' => route('admin.news.index', ['status' => ContentStatus::PendingReview->value]),
            ];
        }

        if ($user->can('program.approve')) {
            $items[] = [
                'icon' => 'programs',
                'label' => __('Programs waiting for approval'),
                'count' => Program::query()->where('status', ContentStatus::PendingReview)->count(),
                'url' => Route::has('admin.programs.index') ? route('admin.programs.index') : null,
            ];
        }

        return array_values(array_filter($items, fn ($item) => $item['count'] > 0));
    }
}

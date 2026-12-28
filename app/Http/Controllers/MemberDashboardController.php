<?php

namespace App\Http\Controllers;

use App\Enums\DonationStatus;
use App\Models\ImpactStatistic;
use App\Models\NewsPost;
use App\Models\Program;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Member home: welcome card, monthly contribution status, giving summary,
 * last donation, foundation impact and news.
 */
class MemberDashboardController extends Controller
{
    /** How many months the contribution strip shows (matches the months a member can still pay for). */
    protected const STATUS_MONTHS = 6;

    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $now = CarbonImmutable::now();
        $paid = fn () => $user->donations()->where('status', DonationStatus::Paid);

        // Months with a paid contribution. A donation counts for the month it
        // was made *for* (User::paidDonationMonths), so paying a missed May in
        // June does not mark June as paid.
        $paidMonths = $user->paidDonationMonths();

        // Monthly donation reminder: shown on days 1-10 of each month until
        // the member has paid this month's contribution.
        $showDonationReminder = $now->day <= 10
            && ! in_array($now->format('Y-m'), $paidMonths, true);

        return view('dashboard', [
            'user' => $user,
            'showDonationReminder' => $showDonationReminder,
            'monthlyStatus' => $this->monthlyStatus($user->approved_at ?? $user->created_at, $paidMonths, $now),
            'giving' => [
                'lifetime' => (float) $paid()->sum('amount'),
                'this_year' => (float) $paid()->whereYear('paid_at', $now->year)->sum('amount'),
                'count' => $paid()->count(),
            ],
            'lastDonation' => $user->donations()->with('donationCategory')->latest()->latest('id')->first(),
            'impactStatistics' => ImpactStatistic::query()->where('is_active', true)->orderBy('sort_order')->limit(4)->get(),
            'recentNews' => NewsPost::query()->published()->latest('published_at')->take(3)->get(),
            'recentPrograms' => Program::published()->with('programCategory')->latest('published_at')->latest('id')->take(6)->get(),
        ]);
    }

    /**
     * The last few months, oldest first, each marked paid / due (current
     * month, not yet paid) / missed. Months before the member joined are left out.
     *
     * @return list<array{key: string, month: CarbonImmutable, state: 'paid'|'due'|'missed'}>
     */
    protected function monthlyStatus(?\DateTimeInterface $joinedAt, array $paidMonths, CarbonImmutable $now): array
    {
        $current = $now->startOfMonth();
        $first = $current->subMonths(self::STATUS_MONTHS - 1);
        $launch = CarbonImmutable::parse(config('launch.contributions_start_at'))->startOfMonth();
        if ($launch->greaterThan($first)) {
            $first = $launch;
        }

        if ($joinedAt) {
            $joined = CarbonImmutable::instance($joinedAt)->startOfMonth();
            $first = $joined->greaterThan($first) ? $joined : $first;
        }

        $months = [];
        for ($month = $first; $month->lessThanOrEqualTo($current); $month = $month->addMonth()) {
            $key = $month->format('Y-m');
            $months[] = [
                'key' => $key,
                'month' => $month,
                'state' => in_array($key, $paidMonths, true) ? 'paid' : ($month->equalTo($current) ? 'due' : 'missed'),
            ];
        }

        return $months;
    }
}

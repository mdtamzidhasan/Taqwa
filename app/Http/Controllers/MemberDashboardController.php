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
    /** Paid months stay on the contribution card this long; unpaid ones always stay. */
    protected const RECENT_MONTHS = 6;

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
        $showDonationReminder = $user->isMonthlyDonor()
            && $now->day <= 10
            && $user->contributionStartMonth()->lessThanOrEqualTo($now)
            && ! in_array($now->format('Y-m'), $paidMonths, true);

        return view('dashboard', [
            'user' => $user,
            'showDonationReminder' => $showDonationReminder,
            'monthlyStatus' => $user->isMonthlyDonor() ? $this->monthlyStatus($user->contributionStartMonth(), $paidMonths, $now) : [],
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
     * Months from the member's start month to the current one, oldest first,
     * each marked paid / due (current month, not yet paid) / missed. Paid
     * months older than RECENT_MONTHS are left out to keep the card short.
     *
     * @return list<array{key: string, month: CarbonImmutable, state: 'paid'|'due'|'missed'}>
     */
    protected function monthlyStatus(CarbonImmutable $start, array $paidMonths, CarbonImmutable $now): array
    {
        $current = $now->startOfMonth();
        $recent = $current->subMonths(self::RECENT_MONTHS - 1);

        $months = [];
        for ($month = $start; $month->lessThanOrEqualTo($current); $month = $month->addMonth()) {
            $key = $month->format('Y-m');
            $isPaid = in_array($key, $paidMonths, true);
            if ($isPaid && $month->lessThan($recent)) {
                continue;
            }
            $months[] = [
                'key' => $key,
                'month' => $month,
                'state' => $isPaid ? 'paid' : ($month->equalTo($current) ? 'due' : 'missed'),
            ];
        }

        return $months;
    }
}

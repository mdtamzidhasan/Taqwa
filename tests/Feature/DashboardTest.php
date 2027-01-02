<?php

namespace Tests\Feature;

use App\Enums\ContentStatus;
use App\Enums\DonationStatus;
use App\Enums\MemberApplicationStatus;
use App\Models\Donation;
use App\Models\DonationCategory;
use App\Models\ImpactStatistic;
use App\Models\MemberApplication;
use App\Models\MemberProfile;
use App\Models\NewsPost;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * These tests assert English page text; the app's default locale is Bangla.
     * (A session locale would be lost by flushSession(), so set the default.)
     */
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.locale' => 'en']);
    }

    protected function admin(array $permissions): User
    {
        $permissions = array_merge(['dashboard.view'], $permissions);
        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $admin = User::factory()->create();
        $admin->givePermissionTo($permissions);

        return $admin;
    }

    protected function paid(array $attributes = []): Donation
    {
        return Donation::factory()->paid()->create($attributes);
    }

    // ---- Admin dashboard ----------------------------------------------------

    public function test_finance_admin_sees_money_cards_and_recent_donations(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 15)->setTime(12, 0));

        $this->paid(['amount' => 1000, 'paid_at' => now()]);                       // today
        $this->paid(['amount' => 500, 'paid_at' => now()->subDays(5)]);            // this month
        $this->paid(['amount' => 1000, 'paid_at' => now()->subMonthNoOverflow()]); // last month
        $pending = Donation::factory()->create(['status' => DonationStatus::Pending, 'amount' => 9999]);

        $this->actingAs($this->admin(['donation.view']))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['month']['amount'] === 1500.0
                && $stats['month']['change'] === 50.0
                && $stats['today']['amount'] === 1000.0
                && $stats['today']['count'] === 1)
            ->assertSee('৳1,500')
            ->assertSee($pending->donation_number)
            ->assertSee(route('admin.donations.show', $pending));
    }

    public function test_content_admin_does_not_see_money_or_member_numbers(): void
    {
        $this->paid(['amount' => 777777, 'paid_at' => now()]);

        $this->actingAs($this->admin(['news.view']))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', [])
            ->assertViewHas('recentDonations', null)
            ->assertDontSee('777,777')
            ->assertDontSee('Recent donations');
    }

    public function test_members_card_counts_active_members_and_new_this_month(): void
    {
        MemberProfile::factory()->for(User::factory()->create(['approved_at' => now()]))->create();
        MemberProfile::factory()->for(User::factory()->create(['approved_at' => now()->subMonths(3)]))->create();
        MemberProfile::factory()->for(User::factory()->suspended()->create(['approved_at' => now()->subMonths(3)]))->create();

        $this->actingAs($this->admin(['user.view']))
            ->get(route('admin.dashboard'))
            ->assertViewHas('stats', fn ($stats) => $stats['members']['active'] === 2
                && $stats['members']['new_this_month'] === 1);
    }

    public function test_needs_attention_lists_pending_work_with_links(): void
    {
        MemberApplication::factory()->count(2)->create(['status' => MemberApplicationStatus::Pending]);
        MemberApplication::factory()->create(['status' => MemberApplicationStatus::UnderReview]);
        Donation::factory()->create(['status' => DonationStatus::Failed]);
        NewsPost::factory()->create(['status' => ContentStatus::PendingReview]);

        $admin = $this->admin(['member-application.view', 'donation.view', 'news.approve', 'news.view']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertViewHas('attention', function ($items) {
                $counts = collect($items)->pluck('count', 'label');

                return $counts['New membership applications'] === 2
                    && $counts['Membership applications under review'] === 1
                    && $counts['Failed payments in the last 7 days'] === 1
                    && $counts['News stories waiting for approval'] === 1;
            })
            ->assertSee(route('admin.member-applications.index', ['status' => 'pending']), false)
            ->assertSee(route('admin.donations.index', ['status' => 'failed']), false)
            ->assertDontSee('All caught up');
    }

    public function test_needs_attention_only_shows_items_the_admin_may_act_on(): void
    {
        MemberApplication::factory()->create(['status' => MemberApplicationStatus::Pending]);
        Donation::factory()->create(['status' => DonationStatus::Failed]);

        // A finance admin sees the failed payment but not the membership application.
        $this->actingAs($this->admin(['donation.view']))
            ->get(route('admin.dashboard'))
            ->assertSee('Failed payments in the last 7 days')
            ->assertDontSee('New membership applications');
    }

    public function test_all_caught_up_when_nothing_is_pending(): void
    {
        $this->actingAs($this->admin(['member-application.view', 'donation.view']))
            ->get(route('admin.dashboard'))
            ->assertViewHas('attention', [])
            ->assertSee('All caught up');
    }

    public function test_donation_history_can_be_filtered_by_status(): void
    {
        $failed = Donation::factory()->create(['status' => DonationStatus::Failed]);
        $paid = $this->paid();

        $this->actingAs($this->admin(['donation.view']))
            ->get(route('admin.donations.index', ['status' => 'failed']))
            ->assertSee($failed->donation_number)
            ->assertDontSee($paid->donation_number);
    }

    // ---- Member dashboard ---------------------------------------------------

    public function test_member_dashboard_shows_giving_summary_and_last_donation(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 20));
        $user = User::factory()->create(['name' => 'Rahim Uddin']);

        $this->paid(['user_id' => $user->id, 'amount' => 1000, 'paid_at' => now()->subYear()]);
        $this->paid(['user_id' => $user->id, 'amount' => 500, 'paid_at' => now()->subMonth()]);
        $latest = Donation::factory()->for($user)->create(['status' => DonationStatus::Pending, 'amount' => 300, 'created_at' => now()]);
        $this->paid(['amount' => 99999, 'paid_at' => now()]); // someone else

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rahim Uddin')
            ->assertViewHas('giving', ['lifetime' => 1500.0, 'this_year' => 500.0, 'count' => 2])
            ->assertSee($latest->donation_number)
            ->assertSee(route('dashboard.donations.show', $latest))
            ->assertDontSee('99,999');
    }

    public function test_member_without_donations_is_invited_to_donate(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('lastDonation', null)
            ->assertSee('Make your first donation');
    }

    public function test_monthly_reminder_shows_in_the_first_ten_days_until_paid(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 5));
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertViewHas('showDonationReminder', true);

        $this->paid(['user_id' => $user->id, 'paid_at' => now()]);
        $this->actingAs($user)->get(route('dashboard'))->assertViewHas('showDonationReminder', false);
    }

    public function test_monthly_reminder_is_hidden_after_the_tenth(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 11));

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertViewHas('showDonationReminder', false);
    }

    // ---- Phase 2: admin charts ----------------------------------------------

    public function test_monthly_trend_covers_twelve_months_including_empty_ones(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 15)->setTime(12, 0));

        $this->paid(['amount' => 1000, 'paid_at' => '2026-06-02 10:00:00']);
        $this->paid(['amount' => 500, 'paid_at' => '2026-06-10 10:00:00']);
        $this->paid(['amount' => 700, 'paid_at' => '2025-07-01 09:00:00']); // oldest month in range
        $this->paid(['amount' => 9999, 'paid_at' => '2025-06-30 09:00:00']); // just outside the range
        Donation::factory()->create(['status' => DonationStatus::Pending, 'amount' => 5555, 'created_at' => now()]);

        $this->actingAs($this->admin(['donation.view']))
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Monthly donations')
            ->assertViewHas('monthlyTrend', function (array $trend) {
                $byMonth = collect($trend)->keyBy('key');

                return count($trend) === 12
                    && $trend[0]['key'] === '2025-07'
                    && $trend[11]['key'] === '2026-06' && $trend[11]['current'] === true
                    && $byMonth['2026-06']['amount'] === 1500.0 && $byMonth['2026-06']['count'] === 2
                    && $byMonth['2025-07']['amount'] === 700.0
                    && $byMonth['2026-01']['amount'] === 0.0;
            });
    }

    public function test_donations_by_fund_are_summed_for_this_year_largest_first(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 15));
        $zakat = DonationCategory::factory()->create(['name_en' => 'Zakat Fund']);
        $general = DonationCategory::factory()->create(['name_en' => 'General Fund']);

        $this->paid(['donation_category_id' => $general->id, 'amount' => 1000, 'paid_at' => '2026-02-01']);
        $this->paid(['donation_category_id' => $zakat->id, 'amount' => 2000, 'paid_at' => '2026-03-01']);
        $this->paid(['donation_category_id' => $zakat->id, 'amount' => 1000, 'paid_at' => '2026-04-01']);
        $this->paid(['donation_category_id' => $zakat->id, 'amount' => 50000, 'paid_at' => '2025-12-31']); // last year

        $this->actingAs($this->admin(['donation.view']))
            ->withSession(['locale' => 'en'])
            ->get(route('admin.dashboard'))
            ->assertViewHas('byFund', function (array $funds) {
                return count($funds) === 2
                    && $funds[0]['name'] === 'Zakat Fund' && $funds[0]['amount'] === 3000.0 && $funds[0]['share'] === 75.0
                    && $funds[1]['name'] === 'General Fund' && $funds[1]['amount'] === 1000.0 && $funds[1]['share'] === 25.0;
            });
    }

    public function test_charts_are_hidden_from_admins_without_donation_access(): void
    {
        $this->actingAs($this->admin(['news.view']))
            ->get(route('admin.dashboard'))
            ->assertViewHas('monthlyTrend', null)
            ->assertViewHas('byFund', null)
            ->assertDontSee('Monthly donations');
    }

    public function test_charts_show_an_empty_message_without_paid_donations(): void
    {
        $this->actingAs($this->admin(['donation.view']))
            ->get(route('admin.dashboard'))
            ->assertSee('No paid donations in this period yet.');
    }

    // ---- Phase 2: member monthly status, impact, news -----------------------

    public function test_monthly_status_marks_paid_due_and_missed_months_since_joining(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 5));
        $user = User::factory()->create(['approved_at' => '2026-03-20']);

        // March paid normally; May paid late (in June) for May.
        $this->paid(['user_id' => $user->id, 'paid_at' => '2026-03-25']);
        $this->paid(['user_id' => $user->id, 'paid_at' => '2026-06-02', 'donation_month' => 5, 'donation_year' => 2026]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertViewHas('monthlyStatus', fn (array $months) => collect($months)->pluck('state', 'key')->all() === [
                '2026-03' => 'paid',
                '2026-04' => 'missed',
                '2026-05' => 'paid',
                '2026-06' => 'due',
            ])
            // Paying May in June does not count as June's contribution.
            ->assertViewHas('showDonationReminder', true)
            ->assertSee(route('dashboard.donate', ['month' => '2026-04']), false)
            ->assertSee(route('dashboard.donate', ['month' => '2026-06']), false)
            ->assertDontSee(route('dashboard.donate', ['month' => '2026-05']), false);
    }

    public function test_monthly_status_shows_every_unpaid_month_since_joining(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 15));
        $user = User::factory()->create(['approved_at' => '2025-09-01']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertViewHas('monthlyStatus', fn (array $months) => count($months) === 10 && $months[0]['key'] === '2025-09');
    }

    public function test_pay_link_preselects_the_month_on_the_donate_page(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 15));
        DonationCategory::factory()->create(['is_active' => true, 'accepts_public_donations' => true]);

        $this->actingAs(User::factory()->create(['approved_at' => now()->subMonths(3)]))
            ->get(route('dashboard.donate', ['month' => '2026-04']))
            ->assertOk()
            ->assertSee('<option value="2026-04" selected', false);
    }

    public function test_member_dashboard_shows_impact_and_latest_news(): void
    {
        ImpactStatistic::factory()->create(['label_en' => 'Families helped', 'label_bn' => 'Families helped', 'value' => '1,250', 'is_active' => true]);
        ImpactStatistic::factory()->create(['label_en' => 'Hidden stat', 'label_bn' => 'Hidden stat', 'is_active' => false]);
        $published = NewsPost::factory()->published()->create();
        $draft = NewsPost::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertSee('Families helped')
            ->assertSee('1,250')
            ->assertDontSee('Hidden stat')
            ->assertSee(route('news.show', $published))
            ->assertDontSee(route('news.show', $draft));
    }

    // ---- Phase 3: top donors, yearly comparison, yearly statement ----------

    public function test_top_donors_group_members_by_account_and_guests_by_phone(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 15));
        $karim = User::factory()->create(['name' => 'Karim Mia']);

        $this->paid(['user_id' => $karim->id, 'amount' => 3000, 'paid_at' => now()]);
        $this->paid(['user_id' => $karim->id, 'amount' => 2000, 'paid_at' => now(), 'donor_name' => 'Old name']);
        $this->paid(['donor_name' => 'Guest A', 'donor_phone' => '01811111111', 'amount' => 4000, 'paid_at' => now(), 'is_anonymous' => true]);
        $this->paid(['donor_name' => 'Guest A', 'donor_phone' => '01811111111', 'amount' => 500, 'paid_at' => now()]);
        $this->paid(['donor_name' => 'Earlier this year', 'donor_phone' => '01822222222', 'amount' => 9000, 'paid_at' => '2026-02-01']);
        Donation::factory()->create(['donor_name' => 'Unpaid', 'status' => DonationStatus::Pending, 'amount' => 99999]);

        $this->actingAs($this->admin(['donation.view']))
            ->get(route('admin.dashboard'))
            ->assertViewHas('topDonors', function (array $top) {
                $month = collect($top['month']);
                $year = collect($top['year']);

                return $month->pluck('amount', 'name')->all() === ['Karim Mia' => 5000.0, 'Guest A' => 4500.0]
                    && $month->firstWhere('name', 'Karim Mia')['count'] === 2
                    && $month->firstWhere('name', 'Guest A')['anonymous'] === true
                    && $year->first()['name'] === 'Earlier this year'
                    && ! $year->contains('name', 'Unpaid');
            })
            ->assertSee('Top donors')
            ->assertSee('Anonymous');
    }

    public function test_yearly_comparison_uses_the_same_period_for_year_to_date(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 15)->setTime(12, 0));

        $this->paid(['amount' => 1000, 'paid_at' => '2026-01-10']);
        $this->paid(['amount' => 2000, 'paid_at' => '2026-06-01']);
        $this->paid(['amount' => 1000, 'paid_at' => '2025-03-01']);  // counts in last year's YTD
        $this->paid(['amount' => 1000, 'paid_at' => '2025-06-15']);  // same day last year: counts
        $this->paid(['amount' => 5000, 'paid_at' => '2025-11-01']);  // after this date last year: full year only
        $this->paid(['amount' => 7777, 'paid_at' => '2024-12-31']);  // two years ago: ignored

        $this->actingAs($this->admin(['donation.view']))
            ->get(route('admin.dashboard'))
            ->assertViewHas('yearly', function (array $yearly) {
                return $yearly['this_year'] === 2026
                    && $yearly['this'][0] === 1000.0 && $yearly['this'][5] === 2000.0
                    && $yearly['last'][2] === 1000.0 && $yearly['last'][10] === 5000.0
                    && $yearly['ytd'] === 3000.0
                    && $yearly['last_ytd'] === 2000.0
                    && $yearly['ytd_change'] === 50.0
                    && $yearly['last_year_total'] === 7000.0;
            })
            ->assertSee('This year vs last year');
    }

    public function test_phase_three_sections_are_hidden_without_donation_access(): void
    {
        $this->actingAs($this->admin(['news.view']))
            ->get(route('admin.dashboard'))
            ->assertViewHas('topDonors', null)
            ->assertViewHas('yearly', null)
            ->assertDontSee('Top donors');
    }

    public function test_member_yearly_statement_lists_only_that_years_paid_donations(): void
    {
        $this->travelTo(now()->setDate(2026, 6, 15));
        $user = User::factory()->create(['name' => 'Rahim Uddin']);
        $zakat = DonationCategory::factory()->create(['name_en' => 'Zakat Fund']);

        $a = $this->paid(['user_id' => $user->id, 'amount' => 1000, 'paid_at' => '2026-02-01', 'donation_category_id' => $zakat->id]);
        $b = $this->paid(['user_id' => $user->id, 'amount' => 2500, 'paid_at' => '2026-05-01']);
        $lastYear = $this->paid(['user_id' => $user->id, 'amount' => 400, 'paid_at' => '2025-12-20']);
        $pending = Donation::factory()->for($user)->create(['status' => DonationStatus::Pending]);
        $someoneElse = $this->paid(['amount' => 777, 'paid_at' => '2026-03-01']);

        $this->actingAs($user)
            ->get(route('dashboard.donations.statement'))
            ->assertOk()
            ->assertViewHas('year', 2026)
            ->assertViewHas('total', 3500.0)
            ->assertViewHas('years', fn ($years) => $years->all() === [2026, 2025])
            ->assertSee('Rahim Uddin')
            ->assertSee($a->donation_number)
            ->assertSee($b->donation_number)
            ->assertDontSee($lastYear->donation_number)
            ->assertDontSee($pending->donation_number)
            ->assertDontSee($someoneElse->donation_number)
            ->assertSee('window.print()', false);

        $this->actingAs($user)
            ->get(route('dashboard.donations.statement', ['year' => 2025]))
            ->assertViewHas('total', 400.0)
            ->assertSee($lastYear->donation_number);
    }

    public function test_statement_for_a_year_without_donations_is_not_found(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard.donations.statement', ['year' => 2001]))
            ->assertNotFound();
    }

    public function test_statement_for_current_year_works_without_any_donations(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard.donations.statement'))
            ->assertOk()
            ->assertViewHas('total', 0.0)
            ->assertDontSee('window.print()', false);
    }
}

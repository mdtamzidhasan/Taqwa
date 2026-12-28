<x-admin-layout :title="__('nav.dashboard')" :breadcrumbs="[[__('nav.dashboard')]]">
    @php
        $money = fn ($amount) => '৳'.number_format((float) $amount);
        $quickActions = array_filter([
            auth()->user()->can('member-application.view') ? ['applications', __('Review applications'), route('admin.member-applications.index')] : null,
            auth()->user()->can('donation.view') ? ['history', __('Donation History'), route('admin.donations.index')] : null,
            auth()->user()->can('news.create') ? ['news', __('Write news'), route('admin.news.create')] : null,
            auth()->user()->can('user.view') ? ['users', __('Users'), route('admin.users.index')] : null,
            ['heart', __('nav.donate'), route('admin.donate')],
        ]);
    @endphp

    <x-admin.page-header
        :title="__('Assalamu Alaikum, :name', ['name' => auth()->user()->name])"
        :description="\App\Support\LocalizedDate::format(now(), pattern: 'l, j F Y')"
    />

    {{-- 1. Summary cards --}}
    @if ($stats)
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @isset($stats['month'])
                <x-admin.stat-card icon="calendar" :label="__('Donations this month')" :value="$money($stats['month']['amount'])">
                    @if ($stats['month']['change'] === null)
                        {{ __('No donations last month to compare') }}
                    @else
                        <x-admin.change :value="$stats['month']['change']" /> {{ __('vs last month') }}
                    @endif
                </x-admin.stat-card>
            @endisset

            @isset($stats['today'])
                <x-admin.stat-card icon="donations" :label="__('Donations today')" :value="$money($stats['today']['amount'])">
                    {{ trans_choice(':count donation|:count donations', $stats['today']['count'], ['count' => $stats['today']['count']]) }}
                </x-admin.stat-card>
            @endisset

            @isset($stats['members'])
                <x-admin.stat-card icon="users" :href="route('admin.users.index')" :label="__('Active members')" :value="number_format($stats['members']['active'])">
                    {{ __('+:count new this month', ['count' => $stats['members']['new_this_month']]) }}
                </x-admin.stat-card>
            @endisset

            @isset($stats['applications'])
                <x-admin.stat-card icon="applications" :href="route('admin.member-applications.index')" :label="__('Pending applications')" :value="number_format($stats['applications'])">
                    {{ $stats['applications'] > 0 ? __('Waiting for a decision') : __('Nothing to review') }}
                </x-admin.stat-card>
            @endisset
        </div>
    @endif

    {{-- 2. Donation trend beside the to-do list --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        @if ($monthlyTrend !== null)
            @php
                $trendItems = array_map(fn ($row) => [
                    'label' => \App\Support\LocalizedDate::format($row['month'], pattern: 'M'),
                    'full' => \App\Support\LocalizedDate::format($row['month'], pattern: 'F Y'),
                    'value' => $row['amount'],
                    'count' => $row['count'],
                    'detail' => trans_choice(':count donation|:count donations', $row['count'], ['count' => $row['count']]),
                    'note' => $row['current'] ? __('so far') : null,
                ], $monthlyTrend);
            @endphp
            <x-charts.column-chart
                class="xl:col-span-2"
                :title="__('Monthly donations')"
                :subtitle="__('Paid donations, last 12 months')"
                :items="$trendItems"
            />
        @endif

        <x-admin.card :title="__('Needs attention')" icon="bell" flush>
            @if ($attention)
                <ul class="divide-y divide-stone-200">
                    @foreach ($attention as $item)
                        @php $tag = $item['url'] ? 'a' : 'div'; @endphp
                        <li>
                            <{{ $tag }} @if ($item['url']) href="{{ $item['url'] }}" @endif
                                class="flex items-center gap-3 px-5 py-3 text-sm text-stone-900 {{ $item['url'] ? 'hover:bg-stone-50' : '' }}">
                                <x-icon :name="$item['icon']" class="h-5 w-5 {{ ($item['danger'] ?? false) ? 'text-red-700' : 'text-stone-500' }}" />
                                <span class="min-w-0 flex-1">{{ $item['label'] }}</span>
                                <x-admin.badge :tone="($item['danger'] ?? false) ? 'red' : 'amber'">{{ $item['count'] }}</x-admin.badge>
                            </{{ $tag }}>
                        </li>
                    @endforeach
                </ul>
            @else
                <x-admin.empty-state compact icon="check-circle" :title="__('All caught up')" :description="__('Nothing needs your attention right now.')" />
            @endif
        </x-admin.card>

        @if ($monthlyTrend === null)
            @include('admin.partials.quick-actions', ['class' => 'xl:col-span-2'])
        @endif
    </div>

    {{-- 3. Recent donations --}}
    @if ($recentDonations !== null)
        <x-admin.card :title="__('Recent donations')" icon="history" flush>
            <x-slot name="actions">
                <a href="{{ route('admin.donations.index') }}" class="inline-flex items-center gap-1 rounded text-sm font-semibold text-orange-700 hover:text-orange-800 hover:underline">{{ __('View all') }}<x-icon name="arrow-right" class="h-4 w-4" /></a>
            </x-slot>
            @if ($recentDonations->isEmpty())
                <x-admin.empty-state compact icon="donations" :title="__('No donations yet.')" />
            @else
                @include('admin.donations._table', ['donations' => $recentDonations])
            @endif
        </x-admin.card>
    @endif

    {{-- 4. This year vs last year, and the split by fund --}}
    @if ($yearly !== null)
        @php
            $fmtYear = fn ($year) => \App\Support\LocalizedDate::format(\Carbon\Carbon::create($year, 1, 1), pattern: 'Y');
            $thisYearValues = array_map(fn ($v, $i) => $i + 1 > $yearly['current_month'] ? null : $v, $yearly['this'], array_keys($yearly['this']));
        @endphp
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            {{-- Blue = the year in focus; grey = context. --}}
            <x-charts.paired-columns
                class="xl:col-span-2"
                :title="__('This year vs last year')"
                :subtitle="__('Paid donations per month')"
                :labels="array_map(fn ($m) => \App\Support\LocalizedDate::format($m, pattern: 'M'), $yearly['months'])"
                :fullLabels="array_map(fn ($m) => \App\Support\LocalizedDate::format($m, pattern: 'F'), $yearly['months'])"
                :series="[
                    ['name' => $fmtYear($yearly['this_year']), 'color' => '#2563a8', 'values' => $thisYearValues],
                    ['name' => $fmtYear($yearly['last_year']), 'color' => '#8c8680', 'values' => $yearly['last']],
                ]"
            />
            <x-charts.bar-list
                :title="__('Donations by fund')"
                :subtitle="__('Paid donations in :year', ['year' => \App\Support\LocalizedDate::format(now(), pattern: 'Y')])"
                :items="$byFund"
            />
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-2 xl:grid-cols-3">
            {{-- Top donors --}}
            <section class="min-w-0 rounded-lg border border-stone-200 bg-white shadow-sm" x-data="{ period: 'month' }">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-200 px-5 py-4">
                    <h2 class="flex items-center gap-2.5 text-base font-semibold"><x-icon name="trophy" class="text-stone-500" />{{ __('Top donors') }}</h2>
                    <div class="flex rounded border border-stone-300 p-0.5 text-xs font-semibold" role="tablist" aria-label="{{ __('admin.dashboard.top_donors_period') }}">
                        @foreach (['month' => __('This month'), 'year' => __('This year')] as $key => $label)
                            <button type="button" role="tab" id="donors-tab-{{ $key }}" aria-controls="donors-{{ $key }}" @click="period = '{{ $key }}'" :aria-selected="(period === '{{ $key }}').toString()"
                                    :class="period === '{{ $key }}' ? 'bg-stone-200 text-stone-900' : 'text-stone-600 hover:text-stone-900'"
                                    class="rounded-md px-3 py-1.5">{{ $label }}</button>
                        @endforeach
                    </div>
                </div>

                @foreach ($topDonors as $key => $donors)
                    <div id="donors-{{ $key }}" aria-labelledby="donors-tab-{{ $key }}" x-show="period === '{{ $key }}'" @if ($key !== 'month') x-cloak @endif role="tabpanel">
                        @if (! $donors)
                            <x-admin.empty-state compact icon="trophy" :title="__('No paid donations in this period yet.')" />
                        @else
                            <ol class="divide-y divide-stone-200">
                                @foreach ($donors as $rank => $donor)
                                    <li class="flex items-center gap-3 px-5 py-3 text-sm">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $rank === 0 ? 'bg-stone-800 text-white' : 'bg-stone-100 text-stone-700' }}">{{ $rank + 1 }}</span>
                                        <div class="min-w-0 flex-1">
                                            <div class="break-words font-medium">
                                                @if ($donor['user'] && auth()->user()->can('view', $donor['user']))
                                                    <a href="{{ route('admin.users.show', $donor['user']) }}" class="rounded hover:text-orange-800 hover:underline">{{ $donor['name'] }}</a>
                                                @else
                                                    {{ $donor['name'] }}
                                                @endif
                                            </div>
                                            <div class="text-xs text-stone-600">
                                                {{ trans_choice(':count donation|:count donations', $donor['count'], ['count' => $donor['count']]) }}
                                                &middot; {{ $donor['user'] ? __('Member') : __('Guest') }}
                                                @if ($donor['anonymous'])
                                                    &middot; <span class="font-semibold">{{ __('Anonymous') }}</span>
                                                @endif
                                            </div>
                                        </div>
                                        <span class="whitespace-nowrap font-semibold tabular-nums">{{ $money($donor['amount']) }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>
                @endforeach
            </section>

            {{-- Year to date: the same calendar span in both years, so the % is fair --}}
            <x-admin.card :title="__('Year to date')" :description="__('admin.dashboard.ytd_hint')" icon="chart">
                <div class="text-2xl font-bold tabular-nums">{{ $money($yearly['ytd']) }}</div>
                <p class="mt-1 text-sm text-stone-600">
                    @if ($yearly['ytd_change'] === null)
                        {{ __('No donations in the same period last year') }}
                    @else
                        <x-admin.change :value="$yearly['ytd_change']" />
                        {{ __('vs :amount by this date last year', ['amount' => $money($yearly['last_ytd'])]) }}
                    @endif
                </p>
                <div class="mt-4 flex justify-between gap-4 border-t border-stone-200 pt-4 text-sm">
                    <span class="text-stone-600">{{ __(':year total', ['year' => $fmtYear($yearly['last_year'])]) }}</span>
                    <span class="font-semibold tabular-nums">{{ $money($yearly['last_year_total']) }}</span>
                </div>
            </x-admin.card>

            {{-- 5. Quick actions --}}
            @include('admin.partials.quick-actions', ['class' => 'lg:col-span-2 xl:col-span-1'])
        </div>
    @endif

    @if ($recentPrograms->isNotEmpty())
        <x-admin.card :title="__('admin.dashboard.programs')" icon="programs">
            <x-slot name="actions">
                <a href="{{ route('dashboard.programs.index') }}" class="inline-flex items-center gap-1 rounded text-sm font-semibold text-orange-700 hover:text-orange-800 hover:underline">{{ __('programs.browse') }}<x-icon name="arrow-right" class="h-4 w-4" /></a>
            </x-slot>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($recentPrograms as $program)
                    <x-admin.program-item :program="$program" :href="route('dashboard.programs.show', $program)" />
                @endforeach
            </div>
        </x-admin.card>
    @endif
</x-admin-layout>

<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('nav.dashboard') }}</h1>
    </x-slot>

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

    <div class="space-y-6">
        <div>
            <h2 class="text-xl font-bold text-black">{{ __('Assalamu Alaikum, :name', ['name' => auth()->user()->name]) }}</h2>
            <p class="mt-1 text-sm text-black">{{ \App\Support\LocalizedDate::format(now(), pattern: 'l, j F Y') }}</p>
        </div>

        {{-- 1. Summary cards --}}
        @if ($stats)
            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                @isset($stats['month'])
                    <div class="bg-white rounded-xl border border-gray-200 p-5">
                        <div class="text-sm font-semibold text-black">{{ __('Donations this month') }}</div>
                        <div class="mt-2 text-2xl font-bold text-orange-700">{{ $money($stats['month']['amount']) }}</div>
                        <div class="mt-1 text-xs text-black">
                            @if ($stats['month']['change'] === null)
                                {{ __('No donations last month to compare') }}
                            @elseif ($stats['month']['change'] >= 0)
                                <span class="font-semibold text-green-700">&#9650; {{ $stats['month']['change'] }}%</span> {{ __('vs last month') }}
                            @else
                                <span class="font-semibold text-red-700">&#9660; {{ abs($stats['month']['change']) }}%</span> {{ __('vs last month') }}
                            @endif
                        </div>
                    </div>
                @endisset

                @isset($stats['today'])
                    <div class="bg-white rounded-xl border border-gray-200 p-5">
                        <div class="text-sm font-semibold text-black">{{ __('Donations today') }}</div>
                        <div class="mt-2 text-2xl font-bold text-orange-700">{{ $money($stats['today']['amount']) }}</div>
                        <div class="mt-1 text-xs text-black">{{ trans_choice(':count donation|:count donations', $stats['today']['count'], ['count' => $stats['today']['count']]) }}</div>
                    </div>
                @endisset

                @isset($stats['members'])
                    <a href="{{ route('admin.users.index') }}" class="block bg-white rounded-xl border border-gray-200 p-5 hover:border-orange-500 transition">
                        <div class="text-sm font-semibold text-black">{{ __('Active members') }}</div>
                        <div class="mt-2 text-2xl font-bold text-orange-700">{{ number_format($stats['members']['active']) }}</div>
                        <div class="mt-1 text-xs text-black">{{ __('+:count new this month', ['count' => $stats['members']['new_this_month']]) }}</div>
                    </a>
                @endisset

                @isset($stats['applications'])
                    <a href="{{ route('admin.member-applications.index') }}" class="block bg-white rounded-xl border p-5 transition hover:border-orange-500 {{ $stats['applications'] > 0 ? 'border-orange-500' : 'border-gray-200' }}">
                        <div class="text-sm font-semibold text-black">{{ __('Pending applications') }}</div>
                        <div class="mt-2 text-2xl font-bold text-orange-700">{{ number_format($stats['applications']) }}</div>
                        <div class="mt-1 text-xs text-black">{{ $stats['applications'] > 0 ? __('Waiting for a decision') : __('Nothing to review') }}</div>
                    </a>
                @endisset
            </div>
        @endif

        {{-- Charts (Phase 2): donation trend and split by fund --}}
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
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
                <x-charts.column-chart
                    class="xl:col-span-2"
                    :title="__('Monthly donations')"
                    :subtitle="__('Paid donations, last 12 months')"
                    :items="$trendItems"
                />
                <x-charts.bar-list
                    :title="__('Donations by fund')"
                    :subtitle="__('Paid donations in :year', ['year' => \App\Support\LocalizedDate::format(now(), pattern: 'Y')])"
                    :items="$byFund"
                />
            </div>
        @endif

        {{-- Phase 3: this year vs last year, and top donors --}}
        @if ($yearly !== null)
            @php
                $fmtYear = fn ($year) => \App\Support\LocalizedDate::format(\Carbon\Carbon::create($year, 1, 1), pattern: 'Y');
                $thisYearValues = array_map(fn ($v, $i) => $i + 1 > $yearly['current_month'] ? null : $v, $yearly['this'], array_keys($yearly['this']));
            @endphp
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
                <x-charts.paired-columns
                    class="xl:col-span-2"
                    :title="__('This year vs last year')"
                    :subtitle="__('Paid donations per month')"
                    :labels="array_map(fn ($m) => \App\Support\LocalizedDate::format($m, pattern: 'M'), $yearly['months'])"
                    :fullLabels="array_map(fn ($m) => \App\Support\LocalizedDate::format($m, pattern: 'F'), $yearly['months'])"
                    :series="[
                        ['name' => $fmtYear($yearly['this_year']), 'color' => '#ea580c', 'values' => $thisYearValues],
                        ['name' => $fmtYear($yearly['last_year']), 'color' => '#257de0', 'values' => $yearly['last']],
                    ]"
                />

                <div class="space-y-6">
                    {{-- Year-to-date: the same calendar span in both years, so the % is fair --}}
                    <div class="bg-white rounded-xl border border-gray-200 p-5">
                        <div class="text-sm font-semibold text-black">{{ __('Year to date') }}</div>
                        <div class="mt-2 text-2xl font-bold text-orange-700">{{ $money($yearly['ytd']) }}</div>
                        <div class="mt-1 text-xs text-black">
                            @if ($yearly['ytd_change'] === null)
                                {{ __('No donations in the same period last year') }}
                            @elseif ($yearly['ytd_change'] >= 0)
                                <span class="font-semibold text-green-700">&#9650; {{ $yearly['ytd_change'] }}%</span>
                                {{ __('vs :amount by this date last year', ['amount' => $money($yearly['last_ytd'])]) }}
                            @else
                                <span class="font-semibold text-red-700">&#9660; {{ abs($yearly['ytd_change']) }}%</span>
                                {{ __('vs :amount by this date last year', ['amount' => $money($yearly['last_ytd'])]) }}
                            @endif
                        </div>
                        <div class="mt-3 border-t border-gray-100 pt-3 text-xs text-black">
                            {{ __(':year total', ['year' => $fmtYear($yearly['last_year'])]) }}: <span class="font-semibold">{{ $money($yearly['last_year_total']) }}</span>
                        </div>
                    </div>

                    {{-- Top donors --}}
                    <div class="bg-white rounded-xl border border-gray-200" x-data="{ period: 'month' }">
                        <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between gap-3">
                            <h2 class="text-base font-bold text-black">{{ __('Top donors') }}</h2>
                            <div class="flex rounded-full border border-gray-300 p-0.5 text-xs font-semibold" role="tablist">
                                @foreach (['month' => __('This month'), 'year' => __('This year')] as $key => $label)
                                    <button type="button" role="tab" @click="period = '{{ $key }}'" :aria-selected="(period === '{{ $key }}').toString()"
                                            :class="period === '{{ $key }}' ? 'bg-orange-700 text-white' : 'text-black hover:text-orange-700'"
                                            class="rounded-full px-3 py-1">{{ $label }}</button>
                                @endforeach
                            </div>
                        </div>

                        @foreach ($topDonors as $key => $donors)
                            <div x-show="period === '{{ $key }}'" @if ($key !== 'month') x-cloak @endif role="tabpanel">
                                @if (! $donors)
                                    <p class="px-5 py-6 text-sm text-black">{{ __('No paid donations in this period yet.') }}</p>
                                @else
                                    <ol class="divide-y divide-gray-100">
                                        @foreach ($donors as $rank => $donor)
                                            <li class="flex items-center gap-3 px-5 py-3 text-sm">
                                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $rank === 0 ? 'bg-orange-700 text-white' : 'border border-gray-300 text-black' }}">{{ $rank + 1 }}</span>
                                                <div class="min-w-0 flex-1">
                                                    <div class="truncate font-medium text-black">
                                                        @if ($donor['user'] && auth()->user()->can('view', $donor['user']))
                                                            <a href="{{ route('admin.users.show', $donor['user']) }}" class="hover:text-orange-700 hover:underline">{{ $donor['name'] }}</a>
                                                        @else
                                                            {{ $donor['name'] }}
                                                        @endif
                                                    </div>
                                                    <div class="text-xs text-black">
                                                        {{ trans_choice(':count donation|:count donations', $donor['count'], ['count' => $donor['count']]) }}
                                                        &middot; {{ $donor['user'] ? __('Member') : __('Guest') }}
                                                        @if ($donor['anonymous'])
                                                            &middot; <span class="font-semibold">{{ __('Anonymous') }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                                <span class="font-bold text-black tabular-nums whitespace-nowrap">{{ $money($donor['amount']) }}</span>
                                            </li>
                                        @endforeach
                                    </ol>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
            {{-- 2. Needs attention --}}
            <div class="bg-white rounded-xl border border-gray-200 xl:col-span-1">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-base font-bold text-black">{{ __('Needs attention') }}</h2>
                </div>

                @if ($attention)
                    <ul class="divide-y divide-gray-100">
                        @foreach ($attention as $item)
                            <li>
                                @php $tag = $item['url'] ? 'a' : 'div'; @endphp
                                <{{ $tag }} @if ($item['url']) href="{{ $item['url'] }}" @endif
                                    class="flex items-center gap-3 px-6 py-3 text-sm text-black {{ $item['url'] ? 'hover:bg-orange-50 transition' : '' }}">
                                    <x-sidebar-icon :name="$item['icon']" class="h-5 w-5 shrink-0 {{ ($item['danger'] ?? false) ? 'text-red-700' : 'text-orange-700' }}" />
                                    <span class="flex-1">{{ $item['label'] }}</span>
                                    <span class="inline-flex min-w-[2rem] justify-center rounded-full px-2 py-0.5 text-xs font-bold text-white {{ ($item['danger'] ?? false) ? 'bg-red-700' : 'bg-orange-700' }}">{{ $item['count'] }}</span>
                                </{{ $tag }}>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="px-6 py-8 text-center">
                        <div class="mx-auto h-10 w-10 rounded-full bg-green-700 text-white flex items-center justify-center" aria-hidden="true">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                        </div>
                        <p class="mt-3 text-sm font-semibold text-black">{{ __('All caught up') }}</p>
                        <p class="text-xs text-black">{{ __('Nothing needs your attention right now.') }}</p>
                    </div>
                @endif
            </div>

            {{-- 3. Recent donations --}}
            @if ($recentDonations !== null)
                <div class="bg-white rounded-xl border border-gray-200 xl:col-span-2">
                    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between gap-4">
                        <h2 class="text-base font-bold text-black">{{ __('Recent donations') }}</h2>
                        <a href="{{ route('admin.donations.index') }}" class="text-sm font-medium text-orange-700 hover:text-orange-800">{{ __('View all') }} &rarr;</a>
                    </div>
                    @if ($recentDonations->isEmpty())
                        <p class="p-6 text-sm text-black">{{ __('No donations yet.') }}</p>
                    @else
                        @include('donations.partials.table', ['donations' => $recentDonations, 'showDonor' => true, 'detailRoute' => 'admin.donations.show'])
                    @endif
                </div>
            @endif
        </div>


            @if($recentPrograms->isNotEmpty())
                <section class="rounded-xl border border-gray-200 bg-white p-6">
                    <div class="mb-5 flex items-center justify-between gap-4"><h2 class="text-xl font-bold">{{ __('nav.programs') }}</h2><a href="{{ route('dashboard.programs.index') }}" class="text-sm font-semibold text-orange-700">{{ __('programs.browse') }} &rarr;</a></div>
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">@foreach($recentPrograms as $program)<x-program-card :program="$program" detail-route="dashboard.programs.show" />@endforeach</div>
                </section>
            @endif

        {{-- 4. Quick actions --}}
        <div class="bg-white rounded-xl border border-gray-200 p-6">
            <h2 class="text-base font-bold text-black">{{ __('Quick actions') }}</h2>
            <div class="mt-4 flex flex-wrap gap-3">
                @foreach ($quickActions as [$icon, $label, $url])
                    <a href="{{ $url }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold text-black bg-white border border-gray-300 hover:border-orange-500 hover:text-orange-700 transition">
                        <x-sidebar-icon :name="$icon" class="h-4 w-4" />
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</x-admin-layout>

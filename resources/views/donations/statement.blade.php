<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('Yearly statement') }}</h1>
    </x-slot>

    @php
        $money = fn ($amount) => \App\Support\Money::format($amount);
        $fmtYear = fn ($y) => \App\Support\LocalizedDate::format(\Carbon\Carbon::create($y, 1, 1), pattern: 'Y');
    @endphp

    <div class="py-8 px-4 sm:px-6 lg:px-8 print:p-0">
        <div class="max-w-4xl space-y-6">
            {{-- Controls (screen only) --}}
            <div class="print:hidden flex flex-wrap items-end justify-between gap-4">
                <a href="{{ route('dashboard.donations') }}" class="text-sm font-medium text-black hover:text-orange-700">&larr; {{ __('Back to donation history') }}</a>

                <div class="flex flex-wrap items-end gap-3">
                    <form method="GET" action="{{ route('dashboard.donations.statement') }}" class="flex items-end gap-2">
                        <div>
                            <x-input-label for="year" :value="__('Year')" />
                            <x-select id="year" name="year" class="mt-1" onchange="this.form.submit()">
                                @foreach ($years as $option)
                                    <option value="{{ $option }}" @selected($option === $year)>{{ $fmtYear($option) }}</option>
                                @endforeach
                            </x-select>
                        </div>
                        <noscript><x-button type="submit" variant="secondary">{{ __('Show') }}</x-button></noscript>
                    </form>

                    @if ($donations->isNotEmpty())
                        <x-button type="button" onclick="window.print()">{{ __('Print statement') }}</x-button>
                    @endif
                </div>
            </div>

            {{-- The statement (this is what gets printed) --}}
            <div class="bg-white rounded-xl border-2 border-orange-500 p-6 sm:p-8 print:border print:border-gray-400 print:rounded-none">
                <div class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-200 pb-5">
                    <div>
                        <div class="inline-flex items-center gap-2 text-lg font-bold text-black">
                            <svg class="h-6 w-6 text-orange-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" />
                            </svg>
                            {{ __('nav.app_name') }}
                        </div>
                        <div class="mt-1 text-sm font-semibold uppercase tracking-wide text-black">
                            {{ __('Annual donation statement :year', ['year' => $fmtYear($year)]) }}
                        </div>
                    </div>
                    <div class="text-right text-sm text-black">
                        <div>{{ __('Issued') }}</div>
                        <div class="font-semibold">{{ \App\Support\LocalizedDate::format(now()) }}</div>
                    </div>
                </div>

                {{-- Donor --}}
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 py-5 text-sm border-b border-gray-200">
                    <div><dt class="text-black">{{ __('Donor') }}</dt><dd class="font-semibold text-black">{{ $user->name }}</dd></div>
                    @if ($user->member_code)
                        <div><dt class="text-black">{{ __('Member code') }}</dt><dd class="font-semibold text-black">{{ $user->member_code }}</dd></div>
                    @endif
                    <div><dt class="text-black">{{ __('Phone number') }}</dt><dd class="font-semibold text-black">{{ $user->phone ?: '—' }}</dd></div>
                    @if ($user->memberProfile?->present_address)
                        <div><dt class="text-black">{{ __('Address') }}</dt><dd class="font-semibold text-black whitespace-pre-line">{{ $user->memberProfile->present_address }}</dd></div>
                    @endif
                </dl>

                @if ($donations->isEmpty())
                    <p class="py-10 text-center text-sm text-black">{{ __('No paid donations in :year.', ['year' => $fmtYear($year)]) }}</p>
                @else
                    {{-- Total --}}
                    <div class="py-5 text-center">
                        <div class="text-sm text-black">{{ __('Total donated in :year', ['year' => $fmtYear($year)]) }}</div>
                        <div class="mt-1 text-3xl font-bold text-orange-700">{{ $money($total) }}</div>
                        <div class="text-xs text-black">{{ trans_choice(':count donation|:count donations', $donations->count(), ['count' => $donations->count()]) }}</div>
                    </div>

                    {{-- Every donation --}}
                    <div class="overflow-x-auto">
                        <table class="data-table min-w-full divide-y divide-gray-200 text-sm">
                            <thead>
                                <tr>
                                    <th class="py-2 pr-4 text-left font-semibold text-black">{{ __('Date') }}</th>
                                    <th class="py-2 pr-4 text-left font-semibold text-black">{{ __('Receipt no.') }}</th>
                                    <th class="py-2 pr-4 text-left font-semibold text-black">{{ __('public.donations.fund') }}</th>
                                    <th class="py-2 pr-4 text-left font-semibold text-black">{{ __('For month') }}</th>
                                    <th class="py-2 text-right font-semibold text-black">{{ __('public.donations.amount') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 tabular-nums">
                                @foreach ($donations as $donation)
                                    <tr>
                                        <td class="py-2 pr-4 text-black whitespace-nowrap">{{ \App\Support\LocalizedDate::format($donation->paid_at) }}</td>
                                        <td class="py-2 pr-4 text-black whitespace-nowrap">{{ $donation->receipt?->receipt_number ?? $donation->donation_number }}</td>
                                        <td class="py-2 pr-4 text-black">{{ $donation->donationCategory?->trans('name') ?? '—' }}</td>
                                        <td class="py-2 pr-4 text-black whitespace-nowrap">
                                            {{ $donation->donation_month && $donation->donation_year
                                                ? \App\Support\LocalizedDate::format(\Carbon\Carbon::create($donation->donation_year, $donation->donation_month, 1), pattern: 'F Y')
                                                : '—' }}
                                        </td>
                                        <td class="py-2 text-right text-black whitespace-nowrap">{{ $money($donation->amount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="border-t-2 border-gray-300">
                                    <td colspan="4" class="py-2 pr-4 text-right font-bold text-black">{{ __('Total') }}</td>
                                    <td class="py-2 text-right font-bold text-black whitespace-nowrap tabular-nums">{{ $money($total) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    {{-- Per fund (useful when Zakat is paid separately) --}}
                    @if ($byFund->count() > 1)
                        <div class="mt-6">
                            <h3 class="text-sm font-bold text-black">{{ __('By fund') }}</h3>
                            <dl class="mt-2 divide-y divide-gray-100 text-sm">
                                @foreach ($byFund as $fund => $amount)
                                    <div class="flex justify-between py-1.5">
                                        <dt class="text-black">{{ $fund }}</dt>
                                        <dd class="font-semibold text-black tabular-nums">{{ $money($amount) }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endif
                @endif

                <p class="mt-6 border-t border-gray-200 pt-5 text-center text-xs text-black">
                    {{ __('This statement lists donations received and confirmed by :org. Thank you for your generous support.', ['org' => __('nav.app_name')]) }}
                </p>
            </div>
        </div>
    </div>
</x-app-layout>

@props([
    'title',
    'subtitle' => null,
    // list of ['name' => string, 'amount' => float, 'count' => int, 'share' => float], largest first
    'items' => [],
    'prefix' => '৳',
])

{{--
    Single-hue horizontal bars (magnitude by category). Names and values are
    text-coloured; the value sits at the bar tip. Count and share are in the
    hover / focus tooltip and in the table view.
--}}
@php
    $max = $items ? max(array_column($items, 'amount')) : 0;
    $money = fn ($value) => $prefix.number_format($value);
@endphp

<div {{ $attributes->merge(['class' => 'bg-white rounded-xl border border-gray-200']) }} x-data="{ hover: null, table: false }">
    <div class="px-6 py-4 border-b border-gray-200 flex items-start justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-black">{{ $title }}</h2>
            @if ($subtitle)
                <p class="text-xs text-black">{{ $subtitle }}</p>
            @endif
        </div>
        @if ($items)
            <button type="button" @click="table = ! table" :aria-pressed="table.toString()"
                    class="shrink-0 text-xs font-semibold text-black border border-gray-300 rounded-full px-3 py-1 hover:border-orange-500 hover:text-orange-700">
                <span x-show="! table">{{ __('Table') }}</span>
                <span x-show="table" x-cloak>{{ __('Chart') }}</span>
            </button>
        @endif
    </div>

    @if (! $items)
        <p class="px-6 py-12 text-center text-sm text-black">{{ __('No paid donations in this period yet.') }}</p>
    @else
        <ul x-show="! table" class="px-6 py-5 space-y-4" aria-label="{{ $title }}">
            @foreach ($items as $i => $item)
                <li tabindex="0" class="relative outline-none rounded focus-visible:bg-orange-50"
                    aria-label="{{ $item['name'] }}: {{ $money($item['amount']) }}, {{ $item['share'] }}%"
                    @mouseenter="hover = {{ $i }}" @mouseleave="hover = null" @focus="hover = {{ $i }}" @blur="hover = null">
                    <div class="text-sm font-medium text-black truncate">{{ $item['name'] }}</div>
                    <div class="mt-1 flex items-center gap-2">
                        <div class="h-4 rounded-r-[4px] bg-orange-600 transition-opacity"
                             :class="hover !== null && hover !== {{ $i }} ? 'opacity-50' : ''"
                             style="width: {{ max($item['amount'] / $max * 75, 0.5) }}%"></div>
                        <span class="text-sm font-semibold text-black whitespace-nowrap tabular-nums">{{ $money($item['amount']) }}</span>
                    </div>

                    <div x-show="hover === {{ $i }}" x-cloak
                         class="pointer-events-none absolute right-0 top-0 z-10 whitespace-nowrap rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs text-black shadow-lg">
                        <div class="text-sm font-bold">{{ $item['share'] }}%</div>
                        <div>{{ trans_choice(':count donation|:count donations', $item['count'], ['count' => $item['count']]) }}</div>
                    </div>
                </li>
            @endforeach
        </ul>

        <div x-show="table" x-cloak class="overflow-x-auto">
            <table class="data-table min-w-full divide-y divide-gray-200 text-sm">
                <thead>
                    <tr>
                        <th class="px-6 py-2 text-left font-semibold text-black">{{ __('public.donations.fund') }}</th>
                        <th class="px-6 py-2 text-right font-semibold text-black">{{ __('Amount') }}</th>
                        <th class="px-6 py-2 text-right font-semibold text-black">{{ __('Share') }}</th>
                        <th class="px-6 py-2 text-right font-semibold text-black">{{ __('Donations') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 tabular-nums">
                    @foreach ($items as $item)
                        <tr>
                            <td class="px-6 py-2 text-black">{{ $item['name'] }}</td>
                            <td class="px-6 py-2 text-right text-black">{{ $money($item['amount']) }}</td>
                            <td class="px-6 py-2 text-right text-black">{{ $item['share'] }}%</td>
                            <td class="px-6 py-2 text-right text-black">{{ $item['count'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

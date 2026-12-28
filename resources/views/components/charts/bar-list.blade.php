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

<div {{ $attributes->merge(['class' => 'min-w-0 rounded-lg border border-stone-200 bg-white shadow-sm']) }} x-data="{ hover: null, table: false }">
    <div class="px-5 py-4 border-b border-stone-200 flex items-start justify-between gap-4">
        <div>
            <h2 class="text-base font-semibold text-stone-900">{{ $title }}</h2>
            @if ($subtitle)
                <p class="mt-0.5 text-xs text-stone-600">{{ $subtitle }}</p>
            @endif
        </div>
        @if ($items)
            <button type="button" @click="table = ! table" :aria-pressed="table.toString()"
                    class="inline-flex min-h-[32px] shrink-0 items-center rounded border border-stone-300 px-3 text-xs font-semibold text-stone-700 hover:border-stone-400 hover:bg-stone-50">
                <span x-show="! table" class="inline-flex items-center gap-1.5"><x-icon name="table" class="h-3.5 w-3.5" />{{ __('Table') }}</span>
                <span x-show="table" x-cloak class="inline-flex items-center gap-1.5"><x-icon name="chart" class="h-3.5 w-3.5" />{{ __('Chart') }}</span>
            </button>
        @endif
    </div>

    @if (! $items)
        <x-admin.empty-state compact icon="chart" :title="__('No paid donations in this period yet.')" />
    @else
        <ul x-show="! table" class="px-6 py-5 space-y-4" aria-label="{{ $title }}">
            @foreach ($items as $i => $item)
                <li tabindex="0" class="relative outline-none rounded focus-visible:bg-stone-100"
                    aria-label="{{ $item['name'] }}: {{ $money($item['amount']) }}, {{ $item['share'] }}%"
                    @mouseenter="hover = {{ $i }}" @mouseleave="hover = null" @focus="hover = {{ $i }}" @blur="hover = null">
                    <div class="text-sm font-medium text-stone-700 truncate">{{ $item['name'] }}</div>
                    <div class="mt-1 flex items-center gap-2">
                        <div class="h-4 rounded-r-[4px] bg-[#2563a8] transition-opacity"
                             :class="hover !== null && hover !== {{ $i }} ? 'opacity-50' : ''"
                             style="width: {{ max($item['amount'] / $max * 75, 0.5) }}%"></div>
                        <span class="text-sm font-semibold text-stone-700 whitespace-nowrap tabular-nums">{{ $money($item['amount']) }}</span>
                    </div>

                    <div x-show="hover === {{ $i }}" x-cloak
                         class="pointer-events-none absolute right-0 top-0 z-10 whitespace-nowrap rounded-lg border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 shadow-lg">
                        <div class="text-sm font-bold">{{ $item['share'] }}%</div>
                        <div>{{ trans_choice(':count donation|:count donations', $item['count'], ['count' => $item['count']]) }}</div>
                    </div>
                </li>
            @endforeach
        </ul>

        <div x-show="table" x-cloak class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="border-b border-stone-200 bg-stone-50 text-xs">
                    <tr>
                        <th class="px-5 py-2.5 text-left font-semibold text-stone-600">{{ __('public.donations.fund') }}</th>
                        <th class="px-5 py-2.5 text-right font-semibold text-stone-600">{{ __('Amount') }}</th>
                        <th class="px-5 py-2.5 text-right font-semibold text-stone-600">{{ __('Share') }}</th>
                        <th class="px-5 py-2.5 text-right font-semibold text-stone-600">{{ __('Donations') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200 tabular-nums">
                    @foreach ($items as $item)
                        <tr>
                            <td class="px-5 py-2.5 text-stone-900">{{ $item['name'] }}</td>
                            <td class="px-5 py-2.5 text-right text-stone-900">{{ $money($item['amount']) }}</td>
                            <td class="px-5 py-2.5 text-right text-stone-900">{{ $item['share'] }}%</td>
                            <td class="px-5 py-2.5 text-right text-stone-900">{{ $item['count'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

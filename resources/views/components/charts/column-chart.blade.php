@props([
    'title',
    'subtitle' => null,
    // list of ['label' => short axis label, 'full' => full label, 'value' => float, 'detail' => ?string, 'note' => ?string]
    'items' => [],
    'prefix' => '৳',
    'valueLabel' => __('Amount'),
    'detailLabel' => __('Donations'),
])

{{--
    Single-series column chart (one hue, so no legend: the title names the series).
    Bars <= 24px, square at the baseline with a 4px rounded top, hairline grid,
    clean y-ticks, only the highest column labelled. Every value is also in the
    table view and in a hover / keyboard-focus tooltip.
--}}
@php
    $values = array_column($items, 'value');
    $max = $values ? max($values) : 0;

    // "Nice" axis: 4 steps of 1 / 2 / 2.5 / 5 x 10^n covering the max.
    $niceMax = 0;
    if ($max > 0) {
        $rough = $max / 4;
        $magnitude = 10 ** floor(log10($rough));
        foreach ([1, 2, 2.5, 5, 10] as $factor) {
            if ($factor * $magnitude >= $rough) {
                $step = $factor * $magnitude;
                break;
            }
        }
        $niceMax = $step * 4;
    }
    $ticks = $niceMax > 0 ? array_map(fn ($i) => $niceMax / 4 * $i, range(0, 4)) : [0];
    $compact = $niceMax >= 10000;
    $tick = function ($value) use ($compact, $prefix) {
        if (! $compact) {
            return $prefix.number_format($value);
        }
        return $value >= 1_000_000
            ? $prefix.rtrim(rtrim(number_format($value / 1_000_000, 1), '0'), '.').'M'
            : $prefix.rtrim(rtrim(number_format($value / 1000, 1), '0'), '.').'K';
    };
    $money = fn ($value) => $prefix.number_format($value);
    $peakIndex = $max > 0 ? array_search($max, $values, true) : null;
@endphp

<div {{ $attributes->merge(['class' => 'bg-white rounded-xl border border-gray-200']) }} x-data="{ hover: null, table: false }">
    <div class="px-6 py-4 border-b border-gray-200 flex items-start justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-black">{{ $title }}</h2>
            @if ($subtitle)
                <p class="text-xs text-black">{{ $subtitle }}</p>
            @endif
        </div>
        <button type="button" @click="table = ! table" :aria-pressed="table.toString()"
                class="shrink-0 text-xs font-semibold text-black border border-gray-300 rounded-full px-3 py-1 hover:border-orange-500 hover:text-orange-700">
            <span x-show="! table">{{ __('Table') }}</span>
            <span x-show="table" x-cloak>{{ __('Chart') }}</span>
        </button>
    </div>

    {{-- Chart --}}
    <div x-show="! table" class="px-4 sm:px-6 pt-6 pb-4">
        @if ($max <= 0)
            <p class="py-12 text-center text-sm text-black">{{ __('No paid donations in this period yet.') }}</p>
        @else
            <div class="flex gap-2">
                {{-- Y axis --}}
                <div class="relative h-56 w-12 shrink-0 text-right text-[11px] text-black tabular-nums" aria-hidden="true">
                    @foreach ($ticks as $value)
                        <span class="absolute right-0 translate-y-1/2" style="bottom: {{ $value / $niceMax * 100 }}%">{{ $tick($value) }}</span>
                    @endforeach
                </div>

                <div class="flex-1 min-w-0">
                    {{-- Plot --}}
                    <div class="relative h-56" role="list" aria-label="{{ $title }}">
                        @foreach ($ticks as $value)
                            <div class="absolute inset-x-0 border-t border-gray-200" style="bottom: {{ $value / $niceMax * 100 }}%" aria-hidden="true"></div>
                        @endforeach

                        <div class="absolute inset-0 flex items-end">
                            @foreach ($items as $i => $item)
                                @php $height = $item['value'] / $niceMax * 100; @endphp
                                <div role="listitem" tabindex="0"
                                     aria-label="{{ $item['full'] }}: {{ $money($item['value']) }}{{ $item['detail'] ? ', '.$item['detail'] : '' }}"
                                     @mouseenter="hover = {{ $i }}" @mouseleave="hover = null"
                                     @focus="hover = {{ $i }}" @blur="hover = null"
                                     class="relative flex h-full flex-1 items-end justify-center outline-none focus-visible:bg-orange-50 rounded">
                                    @if ($item['value'] > 0)
                                        <div class="w-full max-w-[24px] mx-[1px] rounded-t-[4px] bg-orange-600 transition-opacity"
                                             :class="hover !== null && hover !== {{ $i }} ? 'opacity-50' : ''"
                                             style="height: {{ $height }}%"></div>
                                    @endif

                                    @if ($i === $peakIndex)
                                        <span class="pointer-events-none absolute left-1/2 -translate-x-1/2 whitespace-nowrap text-[11px] font-semibold text-black"
                                              style="bottom: calc({{ $height }}% + 4px)" x-show="hover === null">{{ $tick($item['value']) }}</span>
                                    @endif

                                    {{-- Tooltip: value first, label after --}}
                                    <div x-show="hover === {{ $i }}" x-cloak
                                         class="pointer-events-none absolute z-10 whitespace-nowrap rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs text-black shadow-lg
                                                {{ $i < 2 ? 'left-0' : ($i > count($items) - 3 ? 'right-0' : 'left-1/2 -translate-x-1/2') }}"
                                         style="bottom: calc({{ $height }}% + 8px)">
                                        <div class="text-sm font-bold">{{ $money($item['value']) }}</div>
                                        <div>{{ $item['full'] }}</div>
                                        @if ($item['detail'])
                                            <div>{{ $item['detail'] }}</div>
                                        @endif
                                        @if ($item['note'] ?? null)
                                            <div class="italic">{{ $item['note'] }}</div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- X axis --}}
                    <div class="mt-2 flex text-[11px] text-black" aria-hidden="true">
                        @foreach ($items as $i => $item)
                            <div class="flex-1 text-center truncate {{ $i % 2 === 1 ? 'hidden sm:block' : '' }} {{ ($item['note'] ?? null) ? 'font-semibold' : '' }}">{{ $item['label'] }}</div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Table view --}}
    <div x-show="table" x-cloak class="overflow-x-auto">
        <table class="data-table min-w-full divide-y divide-gray-200 text-sm">
            <thead>
                <tr>
                    <th class="px-6 py-2 text-left font-semibold text-black">{{ __('Month') }}</th>
                    <th class="px-6 py-2 text-right font-semibold text-black">{{ $valueLabel }}</th>
                    <th class="px-6 py-2 text-right font-semibold text-black">{{ $detailLabel }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 tabular-nums">
                @foreach (array_reverse($items) as $item)
                    <tr>
                        <td class="px-6 py-2 text-black">{{ $item['full'] }}@if ($item['note'] ?? null) <span class="text-xs">({{ $item['note'] }})</span>@endif</td>
                        <td class="px-6 py-2 text-right text-black">{{ $money($item['value']) }}</td>
                        <td class="px-6 py-2 text-right text-black">{{ $item['count'] ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

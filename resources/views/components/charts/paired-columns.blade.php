@props([
    'title',
    'subtitle' => null,
    'labels' => [],      // short x-axis labels, one per group
    'fullLabels' => [],  // full labels for tooltip / table
    'series' => [],      // two series: [['name' => ..., 'color' => hex, 'values' => [float|null, ...]], ...]
    'prefix' => '৳',
])

{{--
    Two-series grouped columns (e.g. this year vs last year).
    Colours come from a validated categorical pair; a legend is always shown,
    and identity is never colour-only: the tooltip and the table name each series.
    A null value means "no data yet" (e.g. a future month) and draws no bar.
--}}
@php
    $all = array_filter(array_merge(...array_map(fn ($s) => $s['values'], $series)), fn ($v) => $v !== null);
    $max = $all ? max($all) : 0;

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
    $tick = fn ($v) => ! $compact
        ? $prefix.number_format($v)
        : ($v >= 1_000_000
            ? $prefix.rtrim(rtrim(number_format($v / 1_000_000, 1), '0'), '.').'M'
            : $prefix.rtrim(rtrim(number_format($v / 1000, 1), '0'), '.').'K');
    $money = fn ($v) => $v === null ? '—' : $prefix.number_format($v);
    $count = count($labels);
@endphp

<div {{ $attributes->merge(['class' => 'min-w-0 rounded-lg border border-stone-200 bg-white shadow-sm']) }} x-data="{ hover: null, table: false }">
    <div class="px-5 py-4 border-b border-stone-200 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-base font-semibold text-stone-900">{{ $title }}</h2>
            @if ($subtitle)
                <p class="mt-0.5 text-xs text-stone-600">{{ $subtitle }}</p>
            @endif
        </div>
        <div class="flex items-center gap-4">
            {{-- Legend: always present for 2+ series --}}
            <ul class="flex items-center gap-4 text-xs text-stone-700">
                @foreach ($series as $s)
                    <li class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm" style="background: {{ $s['color'] }}" aria-hidden="true"></span>{{ $s['name'] }}</li>
                @endforeach
            </ul>
            <button type="button" @click="table = ! table" :aria-pressed="table.toString()"
                    class="inline-flex min-h-[32px] shrink-0 items-center rounded border border-stone-300 px-3 text-xs font-semibold text-stone-700 hover:border-stone-400 hover:bg-stone-50">
                <span x-show="! table" class="inline-flex items-center gap-1.5"><x-icon name="table" class="h-3.5 w-3.5" />{{ __('Table') }}</span>
                <span x-show="table" x-cloak class="inline-flex items-center gap-1.5"><x-icon name="chart" class="h-3.5 w-3.5" />{{ __('Chart') }}</span>
            </button>
        </div>
    </div>

    <div x-show="! table" class="px-4 sm:px-6 pt-6 pb-4">
        @if ($max <= 0)
            <x-admin.empty-state compact icon="chart" :title="__('No paid donations in this period yet.')" />
        @else
            <div class="flex gap-2">
                <div class="relative h-56 w-14 shrink-0 text-right text-xs text-stone-700 tabular-nums" aria-hidden="true">
                    @foreach ($ticks as $value)
                        <span class="absolute right-0 translate-y-1/2" style="bottom: {{ $value / $niceMax * 100 }}%">{{ $tick($value) }}</span>
                    @endforeach
                </div>

                <div class="flex-1 min-w-0">
                    <div class="relative h-56" role="list" aria-label="{{ $title }}">
                        @foreach ($ticks as $value)
                            <div class="absolute inset-x-0 border-t border-stone-200" style="bottom: {{ $value / $niceMax * 100 }}%" aria-hidden="true"></div>
                        @endforeach

                        <div class="absolute inset-0 flex items-end">
                            @foreach ($labels as $i => $label)
                                @php
                                    $aria = $fullLabels[$i].': '.collect($series)->map(fn ($s) => $s['name'].' '.$money($s['values'][$i]))->implode(', ');
                                @endphp
                                <div role="listitem" tabindex="0" aria-label="{{ $aria }}"
                                     @mouseenter="hover = {{ $i }}" @mouseleave="hover = null" @focus="hover = {{ $i }}" @blur="hover = null"
                                     class="relative flex h-full flex-1 items-end justify-center gap-[2px] outline-none rounded focus-visible:bg-stone-100">
                                    @foreach ($series as $s)
                                        @php $v = $s['values'][$i]; @endphp
                                        <div class="w-full max-w-[12px] rounded-t-[4px] transition-opacity"
                                             :class="hover !== null && hover !== {{ $i }} ? 'opacity-50' : ''"
                                             style="height: {{ $v ? $v / $niceMax * 100 : 0 }}%; background: {{ $s['color'] }}"></div>
                                    @endforeach

                                    <div x-show="hover === {{ $i }}" x-cloak
                                         class="pointer-events-none absolute bottom-full z-10 mb-1 whitespace-nowrap rounded-lg border border-stone-200 bg-white px-3 py-2 text-xs text-stone-700 shadow-lg
                                                {{ $i < 2 ? 'left-0' : ($i > $count - 3 ? 'right-0' : 'left-1/2 -translate-x-1/2') }}">
                                        <div class="font-semibold">{{ $fullLabels[$i] }}</div>
                                        @foreach ($series as $s)
                                            <div class="mt-1 flex items-center gap-2">
                                                <span class="h-0.5 w-3" style="background: {{ $s['color'] }}" aria-hidden="true"></span>
                                                <span class="font-bold tabular-nums">{{ $money($s['values'][$i]) }}</span>
                                                <span>{{ $s['name'] }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-2 flex text-xs text-stone-700" aria-hidden="true">
                        @foreach ($labels as $i => $label)
                            <div class="flex-1 text-center truncate {{ $i % 2 === 1 ? 'hidden sm:block' : '' }}">{{ $label }}</div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div x-show="table" x-cloak class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-xs">
                <tr>
                    <th class="px-5 py-2.5 text-left font-semibold text-stone-600">{{ __('Month') }}</th>
                    @foreach ($series as $s)
                        <th class="px-5 py-2.5 text-right font-semibold text-stone-600">{{ $s['name'] }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-200 tabular-nums">
                @foreach ($labels as $i => $label)
                    <tr>
                        <td class="px-5 py-2.5 text-stone-900">{{ $fullLabels[$i] }}</td>
                        @foreach ($series as $s)
                            <td class="px-5 py-2.5 text-right text-stone-900">{{ $money($s['values'][$i]) }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

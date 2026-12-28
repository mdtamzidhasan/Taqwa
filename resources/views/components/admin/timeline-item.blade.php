@props(['icon' => 'clock', 'tone' => 'grey', 'title', 'by' => null, 'time'])

@php
    $tones = ['green' => 'bg-green-50 text-green-800', 'red' => 'bg-red-50 text-red-800', 'amber' => 'bg-amber-50 text-amber-900', 'grey' => 'bg-stone-100 text-stone-600'];
@endphp

<li class="flex gap-3 text-sm">
    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $tones[$tone] ?? $tones['grey'] }}"><x-icon :name="$icon" class="h-4 w-4" /></span>
    <div class="min-w-0 flex-1">
        <div class="font-semibold text-stone-900">{{ $title }}</div>
        {{ $slot }}
        <div class="mt-0.5 text-xs text-stone-600">@if ($by){{ $by }} · @endif<time datetime="{{ $time->toIso8601String() }}">{{ \App\Support\LocalizedDate::format($time, pattern: 'j M Y, g:i A') }}</time></div>
    </div>
</li>

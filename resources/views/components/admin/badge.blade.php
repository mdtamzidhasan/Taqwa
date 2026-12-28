@props(['tone' => 'grey', 'icon' => null])

@php
    $tones = [
        'green' => 'bg-green-50 text-green-800 ring-green-700/25',
        'amber' => 'bg-amber-50 text-amber-900 ring-amber-700/30',
        'red' => 'bg-red-50 text-red-800 ring-red-700/25',
        'blue' => 'bg-blue-50 text-blue-800 ring-blue-700/25',
        'grey' => 'bg-stone-100 text-stone-700 ring-stone-500/25',
    ];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset '.($tones[$tone] ?? $tones['grey'])]) }}>@if ($icon)<x-icon :name="$icon" class="h-3.5 w-3.5" />@endif{{ $slot }}</span>

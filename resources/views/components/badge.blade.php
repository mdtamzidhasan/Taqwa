@props(['color' => 'sand'])

@php
    // Coloured badge => white text.
    $variants = [
        'sand' => 'bg-gray-800 text-white',
        'green' => 'bg-green-700 text-white',
        'red' => 'bg-red-700 text-white',
        'yellow' => 'bg-orange-700 text-white',
        'gray' => 'bg-gray-600 text-white',
    ];

    $classes = $variants[$color] ?? $variants['sand'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium $classes"]) }}>
    {{ $slot }}
</span>

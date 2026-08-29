@props(['color' => 'sand'])

@php
    $variants = [
        'sand' => 'bg-sand-100 text-sand-800',
        'green' => 'bg-primary-100 text-primary-800',
        'red' => 'bg-red-100 text-red-800',
        'yellow' => 'bg-amber-100 text-amber-800',
        'gray' => 'bg-gray-100 text-gray-700',
    ];

    $classes = $variants[$color] ?? $variants['sand'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium $classes"]) }}>
    {{ $slot }}
</span>

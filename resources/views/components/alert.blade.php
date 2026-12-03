@props(['type' => 'info'])

@php
    // White box + black text; the coloured left border shows the kind of message.
    $variants = [
        'success' => 'border-l-green-600',
        'error' => 'border-l-red-600',
        'warning' => 'border-l-orange-500',
        'info' => 'border-l-gray-400',
    ];

    $classes = $variants[$type] ?? $variants['info'];
@endphp

<div {{ $attributes->merge(['class' => "rounded-lg border border-gray-200 border-l-4 bg-white text-black px-4 py-3 text-sm $classes"]) }} role="alert">
    {{ $slot }}
</div>

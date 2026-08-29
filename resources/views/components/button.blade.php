@props(['variant' => 'primary', 'type' => 'submit'])

@php
    $variants = [
        'primary' => 'bg-primary-700 text-white hover:bg-primary-800 focus-visible:ring-primary-600',
        'secondary' => 'bg-white text-sand-800 border border-sand-300 hover:bg-sand-50 focus-visible:ring-sand-400',
        'danger' => 'bg-red-700 text-white hover:bg-red-800 focus-visible:ring-red-600',
    ];

    $classes = $variants[$variant] ?? $variants['primary'];
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg text-sm font-medium shadow-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed $classes"]) }}>
    {{ $slot }}
</button>

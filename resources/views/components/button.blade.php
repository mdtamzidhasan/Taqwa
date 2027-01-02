@props(['variant' => 'primary', 'type' => 'submit'])

@php
    // Site-wide colour rule: coloured background => white text; white background => black text.
    // Small orange buttons use orange-700 so white text keeps WCAG AA contrast (orange-600 only passes for large text).
    $variants = [
        'primary' => 'bg-orange-700 text-white hover:bg-orange-800 focus-visible:ring-orange-500',
        'secondary' => 'bg-white text-black border border-black hover:bg-black hover:text-white focus-visible:ring-black',
        'danger' => 'bg-red-700 text-white hover:bg-red-800 focus-visible:ring-red-600',
    ];

    $classes = $variants[$variant] ?? $variants['primary'];
@endphp

<button type="{{ $type }}" {{ $attributes->merge(['class' => "inline-flex items-center justify-center gap-2 px-5 py-2 rounded-full text-sm max-md:min-h-[48px] max-md:text-base font-semibold shadow-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed $classes"]) }}>
    {{ $slot }}
</button>

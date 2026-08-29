@props(['type' => 'info'])

@php
    $variants = [
        'success' => 'bg-primary-50 text-primary-800 border-primary-200',
        'error' => 'bg-red-50 text-red-800 border-red-200',
        'warning' => 'bg-sand-50 text-sand-800 border-sand-300',
        'info' => 'bg-sand-50 text-sand-800 border-sand-200',
    ];

    $classes = $variants[$type] ?? $variants['info'];
@endphp

<div {{ $attributes->merge(['class' => "rounded-lg border px-4 py-3 text-sm $classes"]) }} role="alert">
    {{ $slot }}
</div>

@props(['variant' => 'primary', 'size' => 'md', 'type' => 'button', 'href' => null, 'icon' => null, 'label' => null])

{{--
    Button or link that looks like one (pass href). With `label` and no slot it
    is icon-only: the label becomes the accessible name and the tooltip.
--}}
@php
    $variants = [
        'primary' => 'border-orange-700 bg-orange-700 text-white hover:border-orange-800 hover:bg-orange-800',
        'secondary' => 'border-stone-300 bg-white text-stone-900 hover:border-stone-400 hover:bg-stone-50',
        'danger' => 'border-red-700 bg-red-700 text-white hover:border-red-800 hover:bg-red-800',
        'danger-outline' => 'border-stone-300 bg-white text-red-700 hover:border-red-700 hover:bg-red-50',
        'ghost' => 'border-transparent bg-transparent text-stone-600 hover:bg-stone-100 hover:text-stone-900',
    ];
    $iconOnly = $label !== null && $slot->isEmpty();
    $sizes = $iconOnly
        ? ['md' => 'h-10 w-10 max-md:h-11 max-md:w-11', 'sm' => 'h-9 w-9 max-md:h-11 max-md:w-11']
        : ['md' => 'min-h-[40px] px-4 py-2 max-md:min-h-[44px]', 'sm' => 'min-h-[36px] px-3 py-1.5 max-md:min-h-[40px]'];
    $classes = 'inline-flex shrink-0 items-center justify-center gap-2 rounded border text-sm font-semibold transition-colors disabled:cursor-not-allowed disabled:opacity-50 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
    $extra = $iconOnly ? ['aria-label' => $label, 'data-tip' => $label] : [];
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes] + $extra) }}>@if ($icon)<x-icon :name="$icon" class="h-4 w-4" />@endif{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes] + $extra) }}>@if ($icon)<x-icon :name="$icon" class="h-4 w-4" />@endif{{ $slot }}</button>
@endif

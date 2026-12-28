@props(['icon' => null, 'href' => null, 'danger' => false, 'active' => false])

@php
    $classes = 'flex min-h-[40px] w-full items-center gap-2.5 rounded px-3 py-2 text-left text-sm font-medium '
        .($danger ? 'text-red-700 hover:bg-red-50' : ($active ? 'bg-stone-100 text-stone-900' : 'text-stone-700 hover:bg-stone-100 hover:text-stone-900'));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>@if ($icon)<x-icon :name="$icon" class="h-4 w-4" />@endif<span class="min-w-0 flex-1 break-words">{{ $slot }}</span>@if ($active)<x-icon name="check" class="h-4 w-4" />@endif</a>
@else
    <button {{ $attributes->merge(['type' => 'submit', 'class' => $classes]) }}>@if ($icon)<x-icon :name="$icon" class="h-4 w-4" />@endif<span class="min-w-0 flex-1 break-words">{{ $slot }}</span></button>
@endif

@props(['name' => null, 'size' => 'md'])

@php
    $sizes = ['sm' => 'h-8 w-8 text-xs', 'md' => 'h-9 w-9 text-sm', 'lg' => 'h-14 w-14 text-xl'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center justify-center rounded-full bg-stone-200 font-semibold text-stone-700 '.$sizes[$size]]) }} aria-hidden="true">@if (filled($name)){{ mb_strtoupper(mb_substr($name, 0, 1)) }}@else<x-icon name="user" class="h-4 w-4" />@endif</span>

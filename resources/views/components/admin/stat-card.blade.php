@props(['label', 'value', 'icon', 'href' => null])

@php $tag = $href ? 'a' : 'div'; @endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'block min-w-0 rounded-lg border border-stone-200 bg-white p-4 shadow-sm sm:p-5'.($href ? ' transition-colors hover:border-stone-400' : '')]) }}>
    <div class="flex items-start justify-between gap-3">
        <span class="text-[0.8125rem] font-medium leading-snug text-stone-600 sm:text-sm">{{ $label }}</span>
        <span class="hidden h-9 w-9 shrink-0 min-[400px]:flex items-center justify-center rounded bg-stone-100 text-stone-600"><x-icon :name="$icon" /></span>
    </div>
    <div class="mt-1 break-words text-xl font-bold sm:text-2xl tabular-nums text-stone-900">{{ $value }}</div>
    @if ($slot->isNotEmpty())
        <div class="mt-1 text-xs text-stone-600">{{ $slot }}</div>
    @endif
</{{ $tag }}>

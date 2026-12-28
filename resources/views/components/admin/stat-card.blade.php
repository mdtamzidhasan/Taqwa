@props(['label', 'value', 'icon', 'href' => null])

@php $tag = $href ? 'a' : 'div'; @endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'block min-w-0 rounded-lg border border-stone-200 bg-white p-5 shadow-sm'.($href ? ' transition-colors hover:border-stone-400' : '')]) }}>
    <div class="flex items-start justify-between gap-3">
        <span class="text-sm font-medium text-stone-600">{{ $label }}</span>
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded bg-stone-100 text-stone-600"><x-icon :name="$icon" /></span>
    </div>
    <div class="mt-1 break-words text-2xl font-bold tabular-nums text-stone-900">{{ $value }}</div>
    @if ($slot->isNotEmpty())
        <div class="mt-1 text-xs text-stone-600">{{ $slot }}</div>
    @endif
</{{ $tag }}>

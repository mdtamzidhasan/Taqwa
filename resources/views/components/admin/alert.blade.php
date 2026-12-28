@props(['type' => 'info', 'title' => null])

@php
    [$classes, $icon, $iconClass] = match ($type) {
        'success' => ['border-green-700/25 bg-green-50', 'check-circle', 'text-green-700'],
        'error' => ['border-red-700/25 bg-red-50', 'alert-circle', 'text-red-700'],
        'warning' => ['border-amber-700/30 bg-amber-50', 'warning', 'text-amber-700'],
        default => ['border-stone-300 bg-white', 'info', 'text-stone-500'],
    };
@endphp

<div {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-lg border px-4 py-3 text-sm text-stone-900 print:hidden $classes", 'role' => $type === 'error' ? 'alert' : 'status']) }}>
    <x-icon :name="$icon" class="h-5 w-5 {{ $iconClass }}" />
    <div class="min-w-0 flex-1 break-words">
        @if ($title)<p class="font-semibold">{{ $title }}</p>@endif
        {{ $slot }}
    </div>
</div>

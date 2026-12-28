@props(['title', 'description' => null, 'icon' => 'inbox', 'compact' => false])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center px-5 text-center '.($compact ? 'py-8' : 'py-12')]) }}>
    <span class="flex h-11 w-11 items-center justify-center rounded-full bg-stone-100 text-stone-500"><x-icon :name="$icon" /></span>
    <p class="mt-3 text-sm font-semibold text-stone-900">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-md text-sm text-stone-600">{{ $description }}</p>
    @endif
    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>

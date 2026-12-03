@props(['title', 'description' => null])

<div {{ $attributes->merge(['class' => 'text-center py-12 px-4 border border-dashed border-gray-300 rounded-xl bg-white']) }}>
    <h3 class="text-base font-semibold text-black">{{ $title }}</h3>

    @if ($description)
        <p class="mt-1 text-sm text-black">{{ $description }}</p>
    @endif

    @isset($action)
        <div class="mt-4">
            {{ $action }}
        </div>
    @endisset
</div>

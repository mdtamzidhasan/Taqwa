@props(['title', 'description' => null])

<div {{ $attributes->merge(['class' => 'text-center py-12 px-4 border border-dashed border-sand-300 rounded-xl bg-sand-50']) }}>
    <h3 class="text-sm font-semibold text-sand-900">{{ $title }}</h3>

    @if ($description)
        <p class="mt-1 text-sm text-sand-600">{{ $description }}</p>
    @endif

    @isset($action)
        <div class="mt-4">
            {{ $action }}
        </div>
    @endisset
</div>

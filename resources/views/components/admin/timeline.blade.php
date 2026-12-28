@props(['empty'])

<ol {{ $attributes->merge(['class' => 'space-y-5']) }}>
    @if (trim($slot) === '')
        <li class="text-sm text-stone-600">{{ $empty }}</li>
    @else
        {{ $slot }}
    @endif
</ol>

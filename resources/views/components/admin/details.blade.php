@props(['items', 'columns' => 2])

{{-- Label / value pairs. `items` is [label => string or HtmlString]; empty values show a dash. --}}
<dl {{ $attributes->merge(['class' => 'grid grid-cols-1 gap-x-6 gap-y-4 text-sm '.($columns === 1 ? '' : 'sm:grid-cols-2').($columns === 3 ? ' xl:grid-cols-3' : '')]) }}>
    @foreach ($items as $label => $value)
        <div class="min-w-0">
            <dt class="text-xs text-stone-600">{{ $label }}</dt>
            <dd class="mt-0.5 whitespace-pre-line break-words font-medium text-stone-900">{{ filled($value) ? $value : '—' }}</dd>
        </div>
    @endforeach
</dl>

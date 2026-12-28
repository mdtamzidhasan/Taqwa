@props(['action', 'active' => false, 'resetLabel' => null])

{{-- GET filter form. Put x-admin.input / x-admin.select fields in the default slot. --}}
<form method="GET" action="{{ $action }}" role="search" {{ $attributes->merge(['class' => 'rounded-lg border border-stone-200 bg-white p-5 shadow-sm']) }}>
    <div class="flex flex-wrap items-end gap-4">
        {{ $slot }}
        <div class="flex items-center gap-2">
            <x-admin.button type="submit" variant="secondary" icon="filter">{{ __('Filter') }}</x-admin.button>
            @if ($active)
                <x-admin.button variant="ghost" icon="close" :href="$action">{{ $resetLabel ?? __('Clear filters') }}</x-admin.button>
            @endif
        </div>
    </div>
</form>

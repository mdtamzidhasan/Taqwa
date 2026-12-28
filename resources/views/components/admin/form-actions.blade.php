@props(['cancel' => null])

{{-- Save bar that stays in reach at the bottom of long forms. --}}
<div {{ $attributes->merge(['class' => 'sticky bottom-0 z-20 -mx-4 flex flex-wrap items-center justify-end gap-x-4 gap-y-3 border-t border-stone-200 bg-white px-4 py-3 sm:mx-0 sm:rounded-t-lg sm:border-x sm:px-5']) }}>
    @isset($note)<div class="min-w-0 flex-1 basis-64">{{ $note }}</div>@endisset
    <div class="flex items-center gap-2">
        @if ($cancel)<x-admin.button variant="ghost" :href="$cancel">{{ __('Cancel') }}</x-admin.button>@endif
        {{ $slot }}
    </div>
</div>

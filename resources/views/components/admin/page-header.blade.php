@props(['title', 'description' => null, 'back' => null, 'backLabel' => null])

{{-- Page title, short description and action buttons. Optional slots: media, meta, actions. --}}
<div {{ $attributes->merge(['class' => 'print:hidden']) }}>
    @if ($back)
        <a href="{{ $back }}" class="mb-3 inline-flex items-center max-md:mb-1 max-md:min-h-[44px] gap-1.5 rounded text-sm font-medium text-stone-600 hover:text-orange-800">
            <x-icon name="arrow-left" class="h-4 w-4" />{{ $backLabel }}
        </a>
    @endif

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex min-w-0 max-w-full flex-1 basis-80 items-start gap-4">
            @isset($media){{ $media }}@endisset
            <div class="min-w-0">
                <h1 class="break-words text-2xl font-bold leading-tight text-stone-900">{{ $title }}</h1>
                @if ($description)
                    <p class="mt-1 max-w-3xl text-sm text-stone-600">{{ $description }}</p>
                @endif
                @isset($meta)
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-stone-600">{{ $meta }}</div>
                @endisset
            </div>
        </div>
        @isset($actions)
            <div class="flex max-w-full flex-wrap items-center gap-2 max-sm:w-full [&>*]:max-w-full [&>*]:max-sm:flex-1">{{ $actions }}</div>
        @endisset
    </div>
</div>

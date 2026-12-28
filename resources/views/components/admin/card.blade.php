@props(['title' => null, 'description' => null, 'icon' => null, 'flush' => false, 'heading' => 'h2'])

{{-- White card. `flush` drops the body padding for tables and lists. Optional slots: actions, footer. --}}
<section {{ $attributes->merge(['class' => 'min-w-0 rounded-lg border border-stone-200 bg-white shadow-sm']) }}>
    @if ($title || isset($actions))
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 border-b border-stone-200 px-5 py-4">
            <div class="flex min-w-0 items-start gap-2.5">
                @if ($icon)
                    <x-icon :name="$icon" class="mt-0.5 h-5 w-5 text-stone-500" />
                @endif
                <div class="min-w-0">
                    <{{ $heading }} class="break-words text-base font-semibold text-stone-900">{{ $title }}</{{ $heading }}>
                    @if ($description)
                        <p class="mt-0.5 text-xs text-stone-600">{{ $description }}</p>
                    @endif
                </div>
            </div>
            @isset($actions)
                <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif

    <div @class(['p-5' => ! $flush])>{{ $slot }}</div>

    @isset($footer)
        <div class="border-t border-stone-200 px-5 py-4">{{ $footer }}</div>
    @endisset
</section>

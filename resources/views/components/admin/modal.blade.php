@props(['name', 'title', 'description' => null, 'show' => false, 'icon' => 'warning'])

{{--
    Native <dialog>: focus trap, Escape and focus return come from the browser.
    Opens with the same events as the site modal: $dispatch('open-modal', 'name').
--}}
<dialog x-data x-ref="dialog" class="adm-dialog" aria-labelledby="{{ $name }}-title"
        x-init="@js((bool) $show) && $el.showModal()"
        @open-modal.window="$event.detail === '{{ $name }}' && ! $el.open && $el.showModal()"
        @close-modal.window="$event.detail === '{{ $name }}' && $el.close()"
        @click.self="$el.close()">
    <div class="p-5">
        <div class="flex items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-700"><x-icon :name="$icon" /></span>
            <div class="min-w-0">
                <h2 id="{{ $name }}-title" class="text-base font-semibold">{{ $title }}</h2>
                @if ($description)<p class="mt-1 text-sm text-stone-600">{{ $description }}</p>@endif
            </div>
        </div>
        {{ $slot }}
    </div>
</dialog>

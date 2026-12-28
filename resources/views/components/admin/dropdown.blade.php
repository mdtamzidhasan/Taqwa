@props(['width' => 'w-56'])

{{-- Trigger slot must contain a <button>. Escape, arrow keys and outside clicks are handled in admin.js. --}}
<div x-data="adminMenu" class="relative" @click.outside="close()" @keydown.escape.stop="close(true)" @scroll.window="close()" @resize.window="close()">
    <div x-ref="trigger" @click="toggle()">{{ $trigger }}</div>
    <div x-ref="panel" x-show="open" x-cloak
         @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
         @focusout="$event.relatedTarget && ! $root.contains($event.relatedTarget) && close()"
         {{ $attributes->merge(['class' => "fixed z-[60] max-h-[80vh] overflow-y-auto rounded-lg border border-stone-200 bg-white p-1.5 text-left shadow-lg $width"]) }}>
        {{ $slot }}
    </div>
</div>

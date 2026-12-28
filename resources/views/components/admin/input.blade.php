@props(['name', 'label', 'id' => null, 'type' => 'text', 'icon' => null, 'prefix' => null, 'hint' => null, 'hideLabel' => false, 'errorKey' => null, 'wrap' => '', 'bag' => 'default'])

@php
    $id ??= $name;
    $errorKey ??= $name;
    $describedBy = trim(($hint ? "$id-hint " : '').($errors->getBag($bag)->has($errorKey) ? "$id-error" : ''));
@endphp

<x-admin.field :$id :$label :$errorKey :$bag :$hint :$hideLabel :required="$attributes->has('required') && $attributes->get('required') !== false" :class="$wrap">
    <div class="relative">
        @if ($icon)
            <x-icon :name="$icon" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-500" />
        @elseif ($prefix)
            <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-stone-600" aria-hidden="true">{{ $prefix }}</span>
        @endif
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
               @if ($errors->getBag($bag)->has($errorKey)) aria-invalid="true" @endif
               @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
               {{ $attributes->class(['adm-control', 'pl-9' => $icon, 'pl-8' => $prefix && ! $icon]) }}>
    </div>
</x-admin.field>

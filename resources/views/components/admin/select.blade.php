@props(['name', 'label', 'id' => null, 'hint' => null, 'hideLabel' => false, 'errorKey' => null, 'wrap' => ''])

@php
    $id ??= $name;
    $errorKey ??= $name;
    $describedBy = trim(($hint ? "$id-hint " : '').($errors->has($errorKey) ? "$id-error" : ''));
@endphp

<x-admin.field :$id :$label :$errorKey :$hint :$hideLabel :required="$attributes->has('required') && $attributes->get('required') !== false" :class="$wrap">
    <select id="{{ $id }}" name="{{ $name }}"
            @if ($errors->has($errorKey)) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->class(['adm-control']) }}>{{ $slot }}</select>
</x-admin.field>

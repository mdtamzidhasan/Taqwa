@props(['name', 'label', 'id' => null, 'hint' => null, 'errorKey' => null])

@php
    $id ??= $name;
    $errorKey ??= $name;
    $describedBy = trim(($hint ? "$id-hint " : '').($errors->has($errorKey) ? "$id-error" : ''));
@endphp

<x-admin.field :$id :$label :$errorKey :$hint>
    <input id="{{ $id }}" name="{{ $name }}" type="file"
           @if ($errors->has($errorKey)) aria-invalid="true" @endif
           @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
           {{ $attributes->class(['adm-file']) }}>
</x-admin.field>

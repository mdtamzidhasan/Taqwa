@props(['name', 'label', 'id' => null, 'value' => '1', 'hint' => null])

@php $id ??= $name; @endphp

<label for="{{ $id }}" class="flex items-start gap-3 text-sm text-stone-900">
    <input id="{{ $id }}" type="checkbox" name="{{ $name }}" value="{{ $value }}" {{ $attributes->class(['adm-check mt-0.5']) }}>
    <span class="min-w-0">{{ $label }}@if ($hint)<span class="mt-0.5 block text-xs text-stone-600">{{ $hint }}</span>@endif</span>
</label>

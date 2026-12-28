@props(['name', 'label', 'value' => null, 'required' => false, 'wrap' => ''])

{{-- Trix rich text editor; the hidden input is what gets submitted. --}}
<x-admin.field :id="$name.'_editor'" :$label :errorKey="$name" :$required :class="$wrap">
    <input id="{{ $name }}" type="hidden" name="{{ $name }}" value="{{ old($name, $value) }}">
    <trix-editor id="{{ $name }}_editor" input="{{ $name }}" aria-label="{{ $label }}"
                 @if ($errors->has($name)) aria-invalid="true" aria-describedby="{{ $name }}_editor-error" @endif {{ $attributes }}></trix-editor>
</x-admin.field>

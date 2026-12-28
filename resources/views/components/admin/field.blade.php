@props(['id', 'label', 'errorKey', 'hint' => null, 'required' => false, 'optional' => false, 'hideLabel' => false, 'bag' => 'default'])

{{-- Label, control (slot), helper text and inline error. Used by input, select, textarea and editor. --}}
<div {{ $attributes->merge(['class' => 'min-w-0']) }}>
    <label for="{{ $id }}" @class(['mb-1.5 block text-sm font-medium text-stone-900', 'sr-only' => $hideLabel])>{{ $label }}@if ($required)<span class="text-red-700" aria-hidden="true"> *</span>@endif</label>
    {{ $slot }}
    @if ($hint)
        <p id="{{ $id }}-hint" class="mt-1.5 text-xs text-stone-600">{{ $hint }}</p>
    @endif
    @if ($errors->getBag($bag)->has($errorKey))
        <p id="{{ $id }}-error" class="mt-1.5 flex items-start gap-1.5 text-xs font-medium text-red-700"><x-icon name="alert-circle" class="h-4 w-4" /><span>{{ $errors->getBag($bag)->first($errorKey) }}</span></p>
    @endif
</div>

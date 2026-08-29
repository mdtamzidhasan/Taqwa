@props(['value'])

<label {{ $attributes->merge(['class' => 'block font-medium text-sm text-sand-900']) }}>
    {{ $value ?? $slot }}
</label>

@props(['disabled' => false])

<select @disabled($disabled) {{ $attributes->merge(['class' => 'border-sand-300 focus:border-primary-500 focus:ring-primary-500 rounded-lg shadow-sm']) }}>
    {{ $slot }}
</select>

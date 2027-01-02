@props(['disabled' => false])

<select @disabled($disabled) {{ $attributes->merge(['class' => 'border-gray-300 text-black focus:border-orange-500 focus:ring-orange-500 rounded-lg shadow-sm max-md:min-h-[48px]']) }}>
    {{ $slot }}
</select>

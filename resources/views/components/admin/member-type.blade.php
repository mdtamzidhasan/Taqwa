@props(['selected', 'start'])

{{-- Member type, plus the payment start month that only monthly donors have. --}}
@php
    $current = old('member_type', $selected->value);
@endphp

<div {{ $attributes->merge(['class' => 'min-w-0 space-y-4']) }} x-data="{ type: @js($current) }">
    <fieldset>
        <legend class="text-sm font-semibold text-stone-900">{{ __('admin.member_types.title') }}</legend>
        <div class="mt-2 space-y-2">
            @foreach (\App\Enums\MemberType::cases() as $type)
                <label class="flex cursor-pointer items-start gap-3 rounded border border-stone-300 p-3 hover:border-stone-500 has-[:checked]:border-orange-700 has-[:checked]:bg-orange-50">
                    <input type="radio" name="member_type" value="{{ $type->value }}" x-model="type" class="mt-0.5 border-stone-400 text-orange-700 focus:ring-orange-500" @checked($current === $type->value)>
                    <span class="min-w-0">
                        <span class="block text-sm font-semibold text-stone-900">{{ $type->label() }}</span>
                        <span class="mt-0.5 block text-xs text-stone-600">{{ $type->description() }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('member_type')<p class="mt-1.5 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
    </fieldset>

    <x-admin.contribution-start :value="$start" x-show="type === 'monthly'" x-bind:disabled="type !== 'monthly'" />
</div>

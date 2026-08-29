@props(['class' => 'text-sand-600 hover:text-primary-700'])

<div class="flex items-center gap-1 text-sm">
    <a href="{{ route('locale.update', 'bn') }}"
       class="{{ $class }} {{ app()->getLocale() === 'bn' ? 'font-semibold text-primary-700' : '' }}">
        {{ __('nav.bangla') }}
    </a>
    <span class="text-sand-300">/</span>
    <a href="{{ route('locale.update', 'en') }}"
       class="{{ $class }} {{ app()->getLocale() === 'en' ? 'font-semibold text-primary-700' : '' }}">
        {{ __('nav.english') }}
    </a>
</div>

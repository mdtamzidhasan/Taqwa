@props([
    'class' => 'text-black hover:text-orange-700',
    'active' => 'text-black underline decoration-orange-500 decoration-2 underline-offset-4',
    'separator' => 'text-gray-400',
])

{{-- The current language gets ONLY the active classes, so two text colours never compete. --}}
<div class="flex items-center gap-1 text-sm">
    @foreach (['bn' => 'nav.bangla', 'en' => 'nav.english'] as $code => $label)
        @if (! $loop->first)
            <span class="{{ $separator }}" aria-hidden="true">/</span>
        @endif
        <a href="{{ route('locale.update', $code) }}"
           @if (app()->getLocale() === $code) aria-current="true" @endif
           class="{{ app()->getLocale() === $code ? 'font-semibold '.$active : $class }}">
            {{ __($label) }}
        </a>
    @endforeach
</div>

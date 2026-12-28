@props([
    'class' => 'text-black hover:text-orange-700',
    'active' => 'text-black underline decoration-orange-500 decoration-2 underline-offset-4',
    'separator' => 'text-gray-400',
    'variant' => 'inline',
    'align' => 'end',
])

@if ($variant === 'dropdown')
    <div class="relative shrink-0" x-data="{ expanded: false }" x-id="['language-options']" @click.outside="expanded = false" @keydown.escape.stop.prevent="expanded = false; $refs.trigger.focus()">
        <button type="button" x-ref="trigger" @click="expanded = !expanded" @keydown.arrow-down.prevent="expanded = true; $nextTick(() => $refs.choices.querySelector('a')?.focus())"
                aria-expanded="false" :aria-expanded="expanded.toString()" :aria-controls="$id('language-options')"
                aria-label="{{ __('nav.language') }}: {{ app()->getLocale() === 'bn' ? 'বাংলা' : 'English' }}" title="{{ __('nav.language') }}"
                class="inline-flex h-9 items-center justify-center gap-1 rounded-full px-2 transition focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500 {{ $class }}">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <circle cx="12" cy="12" r="9" /><path d="M3 12h18M12 3a17 17 0 0 1 0 18 17 17 0 0 1 0-18Z" />
            </svg>
            <svg class="h-3 w-3 transition-transform" :class="expanded && 'rotate-180'" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.22a.75.75 0 0 1 1.06 0L10 10.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
        </button>
        <ul x-ref="choices" :id="$id('language-options')" x-show="expanded" x-cloak x-transition.origin.top
            class="absolute top-full z-50 mt-2 w-40 overflow-hidden rounded-xl border border-gray-200 bg-white p-1.5 text-sm text-gray-900 shadow-lg {{ $align === 'start' ? 'left-0' : 'right-0' }}" aria-label="{{ __('nav.language') }}">
            @foreach (['en' => 'English', 'bn' => 'বাংলা'] as $code => $label)
                <li>
                    <a href="{{ route('locale.update', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}"
                       @if (app()->getLocale() === $code) aria-current="true" @endif
                       class="flex items-center justify-between rounded-lg px-3 py-2.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500 {{ app()->getLocale() === $code ? 'bg-orange-50 font-semibold text-orange-800' : 'text-gray-800 hover:bg-gray-50' }}">
                        <span>{{ $label }}</span>
                        @if (app()->getLocale() === $code)
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m4 10 4 4 8-8" /></svg>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@else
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
@endif

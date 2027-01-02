@php
    // On the home page the nav sits transparently on top of the hero photo (white/orange text).
    // Every other page keeps the normal white bar.
    $overlay = request()->routeIs('home');

    // Idle and active colours are kept apart so a link only ever gets one text colour.
    // On the white bar: black text, the current page gets an orange underline.
    $idle = $overlay ? 'text-white hover:text-orange-400' : 'text-black hover:text-orange-700';
    $active = $overlay ? 'text-orange-400' : 'text-black font-semibold underline decoration-orange-500 decoration-2 underline-offset-8';
    $link = 'text-sm font-medium '.$idle;
    $navLink = fn (bool $on) => 'text-sm font-medium '.($on ? $active : $idle);
    $mobileIdle = $overlay ? 'text-white hover:text-orange-400' : 'text-black hover:text-orange-700';
    $mobileRow = 'flex min-h-[48px] items-center border-b text-base font-medium '.($overlay ? 'border-white/10 ' : 'border-gray-100 ');
    $mobileNavLink = fn (bool $on) => $mobileRow.($on ? ($overlay ? 'text-orange-400' : 'text-orange-700 font-semibold') : $mobileIdle);
@endphp

<nav x-data="{ open: false }" @click.outside="open = false"
     @keydown.escape.window="if (open) { open = false; $refs.menuToggle.focus() }"
     @resize.window.debounce.150ms="if (window.innerWidth >= 1280) open = false"
     class="{{ $overlay ? 'absolute inset-x-0 top-0 z-50 bg-transparent border-b border-white/15' : 'relative z-50 bg-white border-b border-gray-200' }}">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between gap-3 h-16">
            <div class="flex min-w-0 items-center gap-8">
                <x-public-brand :overlay="$overlay" />

                <div class="hidden xl:flex xl:items-center xl:gap-6">
                    <a href="{{ route('home') }}" class="{{ $navLink(request()->routeIs('home')) }}" @if (request()->routeIs('home')) aria-current="page" @endif>{{ __('nav.home') }}</a>
                    <a href="{{ route('programs.index') }}" class="{{ $navLink(request()->routeIs('programs.*')) }}" @if (request()->routeIs('programs.*')) aria-current="page" @endif>{{ __('nav.programs') }}</a>
                    <a href="{{ route('about') }}" class="{{ $navLink(request()->routeIs('about')) }}" @if (request()->routeIs('about')) aria-current="page" @endif>{{ __('nav.about') }}</a>
                    <a href="{{ route('news.index') }}" class="{{ $navLink(request()->routeIs('news.*')) }}" @if (request()->routeIs('news.*')) aria-current="page" @endif>{{ __('nav.news') }}</a>
                    <a href="{{ route('contact') }}" class="{{ $navLink(request()->routeIs('contact')) }}" @if (request()->routeIs('contact')) aria-current="page" @endif>{{ __('nav.contact') }}</a>
                </div>
            </div>

            <div class="hidden xl:flex xl:items-center xl:gap-4">
                @if ($overlay)
                    <x-language-switcher variant="dropdown" class="text-white hover:bg-white/10 hover:text-orange-400" />
                @else
                    <x-language-switcher variant="dropdown" />
                @endif

                @auth
                    <a href="{{ route('dashboard') }}" class="{{ $link }}">{{ __('nav.dashboard') }}</a>
                @else
                    <a href="{{ route('membership.create') }}" class="{{ $link }}">{{ __('nav.become_member') }}</a>
                    <a href="{{ route('login') }}" class="{{ $link }}">{{ __('nav.member_login') }}</a>
                @endauth

                <a href="{{ route('donations.create') }}"
                   class="inline-flex items-center px-5 py-2 rounded-full text-sm font-bold text-white bg-orange-700 hover:bg-orange-800 shadow-sm">
                    {{ __('nav.donate') }}
                </a>
            </div>

            {{-- Below xl: the donate button stays visible, to the left of the menu icon --}}
            <div class="-me-2 flex shrink-0 items-center gap-2 xl:hidden">
                <a href="{{ route('donations.create') }}"
                   class="inline-flex items-center min-h-[40px] px-4 sm:px-5 rounded-full text-sm font-bold text-white bg-orange-700 hover:bg-orange-800 shadow-sm">
                    {{ __('nav.donate') }}
                </a>
                <button x-ref="menuToggle" @click="open = ! open"
                        type="button"
                        aria-controls="mobile-menu"
                        aria-expanded="false"
                        :aria-expanded="open.toString()"
                        aria-label="{{ __('nav.menu') }}"
                        class="inline-flex items-center justify-center p-2.5 rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500 {{ $overlay ? 'text-white hover:text-orange-400 hover:bg-white/10' : 'text-black hover:text-orange-700 hover:bg-gray-100' }}">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div id="mobile-menu" :class="{'block': open, 'hidden': ! open}"
         class="hidden xl:hidden {{ $overlay ? 'bg-primary-950 border-t border-white/15' : 'bg-white border-t border-gray-200' }}">
        <div class="max-h-[calc(100vh-4rem)] overflow-y-auto px-4 pb-5 pt-1">
            <a href="{{ route('home') }}" class="{{ $mobileNavLink(request()->routeIs('home')) }}" @if (request()->routeIs('home')) aria-current="page" @endif>{{ __('nav.home') }}</a>
            <a href="{{ route('programs.index') }}" class="{{ $mobileNavLink(request()->routeIs('programs.*')) }}" @if (request()->routeIs('programs.*')) aria-current="page" @endif>{{ __('nav.programs') }}</a>
            <a href="{{ route('about') }}" class="{{ $mobileNavLink(request()->routeIs('about')) }}" @if (request()->routeIs('about')) aria-current="page" @endif>{{ __('nav.about') }}</a>
            <a href="{{ route('news.index') }}" class="{{ $mobileNavLink(request()->routeIs('news.*')) }}" @if (request()->routeIs('news.*')) aria-current="page" @endif>{{ __('nav.news') }}</a>
            <a href="{{ route('contact') }}" class="{{ $mobileNavLink(request()->routeIs('contact')) }}" @if (request()->routeIs('contact')) aria-current="page" @endif>{{ __('nav.contact') }}</a>

            <div class="mt-4 grid {{ auth()->check() ? '' : 'grid-cols-2' }} gap-3">
                @php $mobileButton = 'flex min-h-[48px] items-center justify-center rounded-full border px-3 text-center text-sm font-semibold '; @endphp
                @auth
                    <a href="{{ route('dashboard') }}" class="{{ $mobileButton }}border-orange-700 bg-orange-700 text-white">{{ __('nav.dashboard') }}</a>
                @else
                    <a href="{{ route('membership.create') }}" class="{{ $mobileButton }}border-orange-700 bg-orange-700 text-white">{{ __('nav.become_member') }}</a>
                    <a href="{{ route('login') }}" class="{{ $mobileButton }}{{ $overlay ? 'border-white/40 text-white' : 'border-gray-400 text-black' }}">{{ __('nav.member_login') }}</a>
                @endauth
            </div>

            <div class="mt-4 flex gap-2" role="group" aria-label="{{ __('nav.language') }}">
                @foreach (['bn' => 'বাংলা', 'en' => 'English'] as $code => $label)
                    <a href="{{ route('locale.update', $code) }}" lang="{{ $code }}" hreflang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif
                       class="flex min-h-[44px] flex-1 items-center justify-center rounded-lg text-sm {{ app()->getLocale() === $code ? 'font-semibold '.($overlay ? 'bg-white/15 text-orange-400' : 'bg-orange-50 text-orange-800') : $mobileIdle }}">{{ $label }}</a>
                @endforeach
            </div>
        </div>
    </div>
</nav>

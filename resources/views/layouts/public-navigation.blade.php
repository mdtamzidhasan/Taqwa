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
    $mobileLink = 'block py-2 text-sm font-medium '.$mobileIdle;
    $mobileNavLink = fn (bool $on) => 'block py-2 text-sm font-medium '.($on ? $active : $mobileIdle);
@endphp

<nav x-data="{ open: false }"
     class="{{ $overlay ? 'absolute inset-x-0 top-0 z-20 bg-transparent border-b border-white/15' : 'bg-white border-b border-gray-200' }}">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between gap-3 h-16">
            <div class="flex min-w-0 items-center gap-8">
                {{-- On small screens the name shrinks and may wrap to two lines so it never runs into the donate button / menu icon --}}
                <a href="{{ route('home') }}" class="flex min-w-0 items-center font-semibold text-sm leading-tight sm:text-lg sm:leading-normal {{ $overlay ? 'text-white' : 'text-black' }}">
                    <svg class="h-5 w-5 sm:h-6 sm:w-6 shrink-0 me-2 {{ $overlay ? 'text-orange-400' : 'text-orange-500' }}" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" />
                    </svg>
                    <span>{{ __('nav.app_name') }}</span>
                </a>

                <div class="hidden xl:flex xl:items-center xl:gap-6">
                    <a href="{{ route('home') }}" class="{{ $navLink(request()->routeIs('home')) }}">{{ __('nav.home') }}</a>
                    <a href="{{ route('programs.index') }}" class="{{ $navLink(request()->routeIs('programs.*')) }}">{{ __('nav.programs') }}</a>
                    <a href="{{ route('about') }}" class="{{ $navLink(request()->routeIs('about')) }}">{{ __('nav.about') }}</a>
                    <a href="{{ route('news.index') }}" class="{{ $navLink(request()->routeIs('news.*')) }}">{{ __('nav.news') }}</a>
                    <a href="{{ route('contact') }}" class="{{ $navLink(request()->routeIs('contact')) }}">{{ __('nav.contact') }}</a>
                </div>
            </div>

            <div class="hidden xl:flex xl:items-center xl:gap-4">
                @if ($overlay)
                    <x-language-switcher class="text-white hover:text-orange-400" active="text-orange-400" separator="text-white/50" />
                @else
                    <x-language-switcher />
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
                   class="inline-flex items-center px-3 py-1.5 sm:px-5 sm:py-2 rounded-full text-xs sm:text-sm font-bold text-white bg-orange-700 hover:bg-orange-800 shadow-sm">
                    {{ __('nav.donate') }}
                </a>
                <button @click="open = ! open"
                        type="button"
                        aria-controls="mobile-menu"
                        :aria-expanded="open.toString()"
                        aria-label="{{ __('nav.menu') }}"
                        class="inline-flex items-center justify-center p-2 rounded-md focus:outline-none {{ $overlay ? 'text-white hover:text-orange-400 hover:bg-white/10' : 'text-black hover:text-orange-700 hover:bg-gray-100' }}">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div id="mobile-menu" :class="{'block': open, 'hidden': ! open}"
         class="hidden xl:hidden {{ $overlay ? 'bg-gray-900/95 border-t border-white/15' : 'bg-white border-t border-gray-200' }}">
        <div class="pt-2 pb-3 space-y-1 px-4">
            <a href="{{ route('home') }}" class="{{ $mobileNavLink(request()->routeIs('home')) }}">{{ __('nav.home') }}</a>
            <a href="{{ route('programs.index') }}" class="{{ $mobileNavLink(request()->routeIs('programs.*')) }}">{{ __('nav.programs') }}</a>
            <a href="{{ route('about') }}" class="{{ $mobileNavLink(request()->routeIs('about')) }}">{{ __('nav.about') }}</a>
            <a href="{{ route('news.index') }}" class="{{ $mobileNavLink(request()->routeIs('news.*')) }}">{{ __('nav.news') }}</a>
            <a href="{{ route('contact') }}" class="{{ $mobileNavLink(request()->routeIs('contact')) }}">{{ __('nav.contact') }}</a>

            @auth
                <a href="{{ route('dashboard') }}" class="{{ $mobileLink }}">{{ __('nav.dashboard') }}</a>
            @else
                <a href="{{ route('membership.create') }}" class="{{ $mobileLink }}">{{ __('nav.become_member') }}</a>
                <a href="{{ route('login') }}" class="{{ $mobileLink }}">{{ __('nav.member_login') }}</a>
            @endauth

            <div class="pt-2">
                @if ($overlay)
                    <x-language-switcher class="text-white hover:text-orange-400" active="text-orange-400" separator="text-white/50" />
                @else
                    <x-language-switcher />
                @endif
            </div>
        </div>
    </div>
</nav>

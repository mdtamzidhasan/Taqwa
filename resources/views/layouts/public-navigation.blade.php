<nav x-data="{ open: false }" class="bg-white border-b border-sand-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex items-center gap-8">
                <a href="{{ route('home') }}" class="shrink-0 flex items-center font-semibold text-primary-800 text-lg">
                    {{ __('nav.app_name') }}
                </a>

                <div class="hidden lg:flex lg:items-center lg:gap-6">
                    <a href="{{ route('home') }}" class="text-sm font-medium text-sand-700 hover:text-primary-700 {{ request()->routeIs('home') ? 'text-primary-700' : '' }}">{{ __('nav.home') }}</a>
                    <a href="{{ route('programs.index') }}" class="text-sm font-medium text-sand-700 hover:text-primary-700 {{ request()->routeIs('programs.*') ? 'text-primary-700' : '' }}">{{ __('nav.programs') }}</a>
                    <a href="{{ route('about') }}" class="text-sm font-medium text-sand-700 hover:text-primary-700 {{ request()->routeIs('about') ? 'text-primary-700' : '' }}">{{ __('nav.about') }}</a>
                    <a href="{{ route('news.index') }}" class="text-sm font-medium text-sand-700 hover:text-primary-700 {{ request()->routeIs('news.*') ? 'text-primary-700' : '' }}">{{ __('nav.news') }}</a>
                    <a href="{{ route('contact') }}" class="text-sm font-medium text-sand-700 hover:text-primary-700 {{ request()->routeIs('contact') ? 'text-primary-700' : '' }}">{{ __('nav.contact') }}</a>
                </div>
            </div>

            <div class="hidden lg:flex lg:items-center lg:gap-4">
                <x-language-switcher />

                @auth
                    <a href="{{ route('dashboard') }}" class="text-sm font-medium text-sand-700 hover:text-primary-700">{{ __('nav.dashboard') }}</a>
                @else
                    <a href="{{ route('login') }}" class="text-sm font-medium text-sand-700 hover:text-primary-700">{{ __('nav.member_login') }}</a>
                @endauth

                <a href="{{ route('donations.create') }}" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-white bg-primary-700 hover:bg-primary-800 shadow-sm">
                    {{ __('nav.donate') }}
                </a>
            </div>

            <div class="-me-2 flex items-center lg:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-sand-500 hover:text-sand-700 hover:bg-sand-100 focus:outline-none">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <div :class="{'block': open, 'hidden': ! open}" class="hidden lg:hidden border-t border-sand-200">
        <div class="pt-2 pb-3 space-y-1 px-4">
            <a href="{{ route('home') }}" class="block py-2 text-sm font-medium text-sand-700">{{ __('nav.home') }}</a>
            <a href="{{ route('programs.index') }}" class="block py-2 text-sm font-medium text-sand-700">{{ __('nav.programs') }}</a>
            <a href="{{ route('about') }}" class="block py-2 text-sm font-medium text-sand-700">{{ __('nav.about') }}</a>
            <a href="{{ route('news.index') }}" class="block py-2 text-sm font-medium text-sand-700">{{ __('nav.news') }}</a>
            <a href="{{ route('contact') }}" class="block py-2 text-sm font-medium text-sand-700">{{ __('nav.contact') }}</a>

            @auth
                <a href="{{ route('dashboard') }}" class="block py-2 text-sm font-medium text-sand-700">{{ __('nav.dashboard') }}</a>
            @else
                <a href="{{ route('login') }}" class="block py-2 text-sm font-medium text-sand-700">{{ __('nav.member_login') }}</a>
            @endauth

            <a href="{{ route('donations.create') }}" class="block py-2 text-sm font-semibold text-primary-700">{{ __('nav.donate') }}</a>

            <div class="pt-2">
                <x-language-switcher />
            </div>
        </div>
    </div>
</nav>

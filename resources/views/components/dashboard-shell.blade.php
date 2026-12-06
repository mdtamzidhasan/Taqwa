@props(['nav'])

{{--
    Shared shell for the admin and member areas:
    - lg and up: black sidebar fixed to the viewport height, so it stays put while the page scrolls.
    - below lg: the same sidebar slides in from a menu button in the top bar.
--}}
<div x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false" class="flex">
    <aside class="print:hidden w-64 shrink-0 bg-black text-white sticky top-0 self-start h-screen overflow-y-auto hidden lg:block">
        @include($nav)
    </aside>

    <div x-show="sidebarOpen" x-cloak class="print:hidden fixed inset-0 z-40 lg:hidden" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-black/50" @click="sidebarOpen = false" aria-hidden="true"></div>
        <aside class="relative w-64 max-w-[80%] h-full bg-black text-white overflow-y-auto">
            @include($nav)
        </aside>
    </div>

    <div class="flex-1 min-w-0">
        <header class="print:hidden bg-white border-b border-gray-200">
            <div class="px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" @click="sidebarOpen = true" :aria-expanded="sidebarOpen.toString()"
                            aria-label="{{ __('nav.menu') }}"
                            class="lg:hidden -ms-2 p-2 rounded-md text-black hover:text-orange-700 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500">
                        <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    @isset($header)
                        <div class="min-w-0">{{ $header }}</div>
                    @endisset
                </div>

                <div class="flex items-center gap-4">
                    <x-language-switcher />

                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center gap-1 text-sm font-medium text-black hover:text-orange-700">
                                {{ auth()->user()?->name }}
                                <svg class="fill-current h-4 w-4" viewBox="0 0 20 20" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">
                                {{ __('nav.profile') }}
                            </x-dropdown-link>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')"
                                        onclick="event.preventDefault(); this.closest('form').submit();">
                                    {{ __('nav.logout') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
            </div>
        </header>

        <main {{ $attributes->merge(['class' => '']) }}>
            {{ $slot }}
        </main>
    </div>
</div>

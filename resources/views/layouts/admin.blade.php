<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ ($title ?? __('nav.admin')) . ' - ' . config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-sand-50 text-sand-900">
        <div class="flex">
            @include('layouts.admin-navigation')

            <div class="flex-1 min-w-0">
                <header class="bg-white border-b border-sand-200">
                    <div class="px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
                        @isset($header)
                            <div>{{ $header }}</div>
                        @else
                            <div></div>
                        @endisset

                        <div class="flex items-center gap-4">
                            <x-language-switcher />

                            <x-dropdown align="right" width="48">
                                <x-slot name="trigger">
                                    <button class="inline-flex items-center gap-1 text-sm font-medium text-sand-700 hover:text-primary-700">
                                        {{ auth()->user()?->name }}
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

                <main class="p-4 sm:p-6 lg:p-8">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </body>
</html>

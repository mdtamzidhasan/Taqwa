<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-sand-900 bg-white">
        <div class="min-h-screen flex flex-col">
            @include('layouts.public-navigation')

            <main class="flex-1">
                {{ $slot }}
            </main>

            <footer class="bg-primary-900 text-primary-50 mt-16">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 sm:grid-cols-3 gap-8">
                    <div>
                        <h3 class="font-semibold text-white">{{ __('nav.app_name') }}</h3>
                        <p class="mt-2 text-sm text-primary-200">{{ config('app.name') }}</p>
                    </div>

                    <div>
                        <h4 class="font-semibold text-white text-sm">{{ __('nav.programs') }}</h4>
                        <ul class="mt-2 space-y-1 text-sm text-primary-200">
                            <li><a href="{{ route('programs.index') }}" class="hover:text-white">{{ __('nav.programs') }}</a></li>
                            <li><a href="{{ route('news.index') }}" class="hover:text-white">{{ __('nav.news') }}</a></li>
                            <li><a href="{{ route('about') }}" class="hover:text-white">{{ __('nav.about') }}</a></li>
                        </ul>
                    </div>

                    <div>
                        <h4 class="font-semibold text-white text-sm">{{ __('nav.contact') }}</h4>
                        <ul class="mt-2 space-y-1 text-sm text-primary-200">
                            <li><a href="{{ route('contact') }}" class="hover:text-white">{{ __('nav.contact') }}</a></li>
                        </ul>
                    </div>
                </div>

                <div class="border-t border-primary-800">
                    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 text-xs text-primary-300">
                        &copy; {{ now()->year }} {{ __('nav.app_name') }}
                    </div>
                </div>
            </footer>
        </div>
    </body>
</html>

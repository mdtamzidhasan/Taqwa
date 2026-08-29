<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-sand-900 antialiased">
        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-sand-50">
            <div class="flex flex-col items-center gap-2">
                <a href="{{ route('home') }}" class="font-semibold text-xl text-primary-800">
                    {{ __('nav.app_name') }}
                </a>
            </div>

            <div class="w-full sm:max-w-md mt-6 px-6 py-4 bg-white shadow-sm overflow-hidden sm:rounded-xl border border-sand-200">
                {{ $slot }}
            </div>

            <div class="mt-4">
                <x-language-switcher />
            </div>
        </div>
    </body>
</html>

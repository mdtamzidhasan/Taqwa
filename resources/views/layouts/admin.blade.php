<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ ($title ?? __('nav.admin')) . ' - ' . config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-white text-black">
        <x-dashboard-shell nav="layouts.admin-navigation" class="p-4 sm:p-6 lg:p-8">
            @isset($header)
                <x-slot name="header">{{ $header }}</x-slot>
            @endisset

            {{ $slot }}
        </x-dashboard-shell>
    </body>
</html>

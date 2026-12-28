<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            $pageTitle = $title ? $title.' — '.__('nav.app_name') : __('nav.app_name');
            $pageDescription = $description ?? __('Supporting families and communities across Bangladesh through transparent, dignified welfare programs.');
            $pageCanonical = $canonical ?? url()->current();
        @endphp

        <title>{{ $pageTitle }}</title>
        <meta name="description" content="{{ $pageDescription }}">
        <link rel="canonical" href="{{ $pageCanonical }}">

        <meta property="og:site_name" content="{{ __('nav.app_name') }}">
        <meta property="og:title" content="{{ $pageTitle }}">
        <meta property="og:description" content="{{ $pageDescription }}">
        <meta property="og:type" content="{{ $type }}">
        <meta property="og:url" content="{{ $pageCanonical }}">
        <meta property="og:locale" content="{{ app()->getLocale() === 'bn' ? 'bn_BD' : 'en_US' }}">
        @if ($image)
            <meta property="og:image" content="{{ $image }}">
        @endif

        <meta name="twitter:card" content="{{ $image ? 'summary_large_image' : 'summary' }}">
        <meta name="twitter:title" content="{{ $pageTitle }}">
        <meta name="twitter:description" content="{{ $pageDescription }}">
        @if ($image)
            <meta name="twitter:image" content="{{ $image }}">
        @endif

        @stack('structured-data')

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-black bg-white">
        <div class="min-h-screen flex flex-col">
            <div class="print:hidden">
                @include('layouts.public-navigation')
            </div>

            <main class="flex-1">
                {{ $slot }}
            </main>

            {{-- Dark green footer with a faint mosque skyline behind it => white text, orange on hover --}}
            @php
                $footerLink = 'text-white/90 hover:text-orange-400 transition';
            @endphp
            <x-payment-methods />
            <footer class="relative isolate overflow-hidden mt-16 print:hidden bg-gradient-to-b from-primary-900 to-primary-950 text-white">
                <img src="{{ asset('images/footer-mosque.svg') }}" alt="" aria-hidden="true"
                     class="pointer-events-none absolute bottom-0 -z-10 w-full h-auto min-w-[900px] left-1/2 -translate-x-1/2 opacity-[0.06]">

                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-16 pb-12 grid grid-cols-2 gap-x-6 gap-y-10 lg:grid-cols-12">
                    <div class="col-span-2 lg:col-span-5">
                        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-xl font-bold text-white">
                            <svg class="h-7 w-7 text-orange-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                <path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" />
                            </svg>
                            {{ __('nav.app_name') }}
                        </a>
                        <p class="mt-5 max-w-md text-base leading-relaxed text-white">
                            {{ __('footer.about_text') }}
                        </p>
                    </div>

                    <div class="lg:col-span-2">
                        <h2 class="text-xl font-bold text-orange-400">{{ __('footer.menu') }}</h2>
                        <ul class="mt-5 space-y-4 text-base">
                            <li><a href="{{ route('about') }}" class="{{ $footerLink }}">{{ __('nav.about') }}</a></li>
                            <li><a href="{{ route('programs.index') }}" class="{{ $footerLink }}">{{ __('nav.programs') }}</a></li>
                            <li><a href="{{ route('news.index') }}" class="{{ $footerLink }}">{{ __('nav.news') }}</a></li>
                        </ul>
                    </div>

                    <div class="lg:col-span-3">
                        <h2 class="text-xl font-bold text-orange-400">{{ __('footer.join') }}</h2>
                        <ul class="mt-5 space-y-4 text-base">
                            <li><a href="{{ route('donations.create') }}" class="{{ $footerLink }}">{{ __('nav.donate') }}</a></li>
                            <li><a href="{{ route('login') }}" class="{{ $footerLink }}">{{ __('nav.member_login') }}</a></li>
                        </ul>
                    </div>

                    <div class="lg:col-span-2">
                        <h2 class="text-xl font-bold text-orange-400">{{ __('footer.others') }}</h2>
                        <ul class="mt-5 space-y-4 text-base">
                            @foreach(['privacy' => 'Privacy', 'terms' => 'Terms', 'refunds' => 'Refunds'] as $slug => $label)
                            <li><a href="{{ route('information', $slug) }}" class="{{ $footerLink }}">{{ __($label) }}</a></li>
                            @endforeach
                            <li><a href="{{ route('contact') }}" class="{{ $footerLink }}">{{ __('nav.contact') }}</a></li>
                        </ul>
                    </div>
                </div>

                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="border-t border-white/10 py-6 text-center text-sm text-white">
                        &copy; {{ now()->year }} {{ __('nav.app_name') }}
                    </div>
                </div>
            </footer>
        </div>
    </body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('Log in') }} | {{ __('nav.app_name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
{{--
    A dark warm room (the home hero's colours) with a desk lamp: pulling its cord switches the light on and brings in the login card;
    each further pull changes the light's colour, and the last one switches it off. Without JavaScript, or
    with an error or status message to show, the card is simply visible.
--}}
<body class="lamp-login font-sans antialiased" data-lamp @if ($errors->any() || session('status')) data-lamp-on @endif>
    <main class="lamp-stage">
        <div class="lamp-side">
            <a href="{{ route('home') }}" class="lamp-brand">{{ __('nav.app_name') }}</a>

            {{-- The cord sits inside the lamp, so it shrinks and moves with the drawing on small screens. --}}
            <div class="lamp">
                <div class="lamp-light" aria-hidden="true"></div>
                <svg class="lamp-drawing" viewBox="0 0 220 340" aria-hidden="true">
                    {{-- Arm and joints (drawn first, so the shade sits in front) --}}
                    <path class="lamp-arm" d="M118 40 L150 150 L92 262 L104 318"/>
                    <circle class="lamp-joint" cx="150" cy="150" r="6"/>
                    <circle class="lamp-joint" cx="92" cy="262" r="6"/>
                    {{-- Shade --}}
                    <path class="lamp-shade" d="M60 92 Q60 40 110 34 Q160 40 160 92 Z"/>
                    <ellipse class="lamp-rim" cx="110" cy="92" rx="52" ry="9"/>
                    <ellipse class="lamp-bulb" cx="110" cy="94" rx="30" ry="5"/>
                    {{-- Base --}}
                    <ellipse class="lamp-base" cx="104" cy="322" rx="46" ry="9"/>
                </svg>

                <button type="button" class="lamp-cord" data-lamp-cord aria-pressed="false"
                        data-label-on="{{ __('Switch the light on') }}" data-label-next="{{ __('Change the light colour') }}" data-label-off="{{ __('Switch the light off') }}"
                        aria-label="{{ __('Switch the light on') }}">
                    <span class="lamp-cord-string"></span>
                    <span class="lamp-cord-knob"></span>
                </button>
            </div>
            <p class="lamp-hint">{{ __('Pull the cord') }}</p>
        </div>

        <section class="lamp-card" aria-labelledby="login-heading">
            <p class="lamp-card-eyebrow">{{ __('nav.member_login') }}</p>
            <h1 id="login-heading" class="lamp-card-title">{{ __('Welcome') }}</h1>
            <p class="lamp-card-lead">{{ __('Log in to continue') }}</p>

            @if (session('status'))
                <p class="mb-4 rounded-lg bg-white/10 px-3 py-2 text-sm text-white" role="status">{{ session('status') }}</p>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf

                <div>
                    <label for="login" class="lamp-label">{{ __('Phone or Email') }}</label>
                    <input id="login" class="lamp-input" placeholder="{{ __('01XXXXXXXXX or you@example.com') }}" type="text" name="login" value="{{ old('login') }}"
                           required autocomplete="username" @if ($errors->any() || session('status')) autofocus @endif @error('login') aria-invalid="true" aria-describedby="login-error" @enderror>
                    @error('login')
                        <p id="login-error" class="lamp-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-4">
                    <label for="password" class="lamp-label">{{ __('Password') }}</label>
                    <input id="password" class="lamp-input" placeholder="{{ __('Your password') }}" type="password" name="password"
                           required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    @error('password')
                        <p id="password-error" class="lamp-error">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mt-4 flex items-center justify-between gap-3">
                    <label for="remember_me" class="inline-flex items-center">
                        <input id="remember_me" type="checkbox" name="remember"
                               class="rounded border-white/30 bg-white/10 text-orange-600 shadow-sm focus:ring-orange-500 focus:ring-offset-stone-900">
                        <span class="ms-2 text-sm text-white/80">{{ __('Remember me') }}</span>
                    </label>

                    @if (Route::has('password.request'))
                        <a class="text-sm text-white/80 underline hover:text-orange-400 rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-400"
                           href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
                    @endif
                </div>

                <x-primary-button class="mt-6 w-full">{{ __('Log in') }}</x-primary-button>
            </form>

            <div class="mt-5 flex justify-center">
                <x-language-switcher class="text-white/70 hover:text-orange-400"
                                     active="text-white underline decoration-orange-400 decoration-2 underline-offset-4"
                                     separator="text-white/30" />
            </div>
        </section>
    </main>
</body>
</html>

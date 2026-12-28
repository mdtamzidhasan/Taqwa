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
<body class="member-login font-sans antialiased">
    <header class="login-header">
        <x-public-brand />
        <nav aria-label="{{ __('nav.language') }}" class="login-languages">
            <x-language-switcher class="text-orange-800 hover:text-orange-950" active="text-orange-700 underline decoration-orange-600 decoration-2 underline-offset-4" separator="text-orange-200" />
        </nav>
    </header>

    <main class="login-main">
        <section class="login-story" aria-labelledby="story-heading">
            <div class="login-story-copy">
                <span class="login-eyebrow"><span aria-hidden="true"></span>{{ __('auth.login.community') }}</span>
                <h2 id="story-heading">{{ __('auth.login.headline') }} <em>{{ __('auth.login.headline_accent') }}</em></h2>
                <p>{{ __('auth.login.story') }}</p>
            </div>
            <div class="login-photo">
                <img src="{{ asset('images/hero-children.jpg') }}" alt="{{ __('auth.login.photo_alt') }}" width="1920" height="1280" fetchpriority="high">
                <div class="login-photo-caption">
                    <span class="login-heart" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/></svg>
                    </span>
                    <div><strong>{{ __('auth.login.caption') }}</strong><span>{{ __('auth.login.caption_detail') }}</span></div>
                </div>
            </div>
            <p class="login-story-note"><span aria-hidden="true">✦</span> {{ __('auth.login.note') }}</p>
        </section>

        <section class="login-form-panel" aria-labelledby="login-heading">
            <div class="login-form-content">
                <div class="login-welcome-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/></svg>
                </div>
                <p class="login-form-eyebrow">{{ __('nav.member_login') }}</p>
                <h1 id="login-heading">{{ __('auth.login.welcome') }}</h1>
                <p class="login-form-lead">{{ __('auth.login.lead') }}</p>

                @if (session('status'))
                    <p class="login-status" role="status">{{ session('status') }}</p>
                @endif

                <form method="POST" action="{{ route('login') }}" class="login-form">
                    @csrf
                    <div>
                        <label for="login" class="login-label">{{ __('Phone or Email') }}</label>
                        <input id="login" class="login-input" placeholder="{{ __('01XXXXXXXXX or you@example.com') }}" type="text" name="login" value="{{ old('login') }}"
                               required autocomplete="username" autocapitalize="none" spellcheck="false" @error('login') aria-invalid="true" aria-describedby="login-error" @enderror>
                        @error('login')
                            <p id="login-error" class="login-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-data="{ showPassword: false }">
                        <label for="password" class="login-label">{{ __('Password') }}</label>
                        <div class="login-password-wrap">
                            <input id="password" class="login-input" placeholder="{{ __('Your password') }}" type="password" :type="showPassword ? 'text' : 'password'" name="password"
                                   required autocomplete="current-password" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                            <button type="button" class="login-password-toggle" x-cloak @click="showPassword = !showPassword"
                                    aria-controls="password" :aria-pressed="showPassword.toString()" aria-pressed="false"
                                    aria-label="{{ __('auth.login.show_password') }}" :aria-label="showPassword ? @js(__('auth.login.hide_password')) : @js(__('auth.login.show_password'))">
                                <svg x-show="!showPassword" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg x-show="showPassword" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m3 3 18 18M10.6 5.1 12 5c6.4 0 10 7 10 7a21 21 0 0 1-3.1 4M6 6.5A23 23 0 0 0 2 12s3.6 7 10 7c1.8 0 3.4-.5 4.8-1.3M10 10a3 3 0 0 0 4 4"/></svg>
                            </button>
                        </div>
                        @error('password')
                            <p id="password-error" class="login-error" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="login-form-options">
                        <label for="remember_me" class="login-remember">
                            <input id="remember_me" type="checkbox" name="remember" @checked(old('remember'))>
                            <span>{{ __('Remember me') }}</span>
                        </label>
                        @if (Route::has('password.request'))
                            <a class="login-text-link" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
                        @endif
                    </div>

                    <button type="submit" class="login-submit">
                        {{ __('Log in') }}
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-5-5 5 5-5 5"/></svg>
                    </button>
                </form>

                <p class="login-help">{{ __('auth.login.need_help') }} <a class="login-text-link" href="{{ route('contact') }}">{{ __('auth.login.contact') }}</a></p>
                <div class="login-form-footer">
                    <a href="{{ route('home') }}" class="login-back">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m5-5-5 5 5 5"/></svg>
                        {{ __('auth.login.back') }}
                    </a>
                </div>
            </div>
        </section>
    </main>

    <footer class="login-footer">&copy; {{ now()->year }} {{ __('nav.app_name') }}<span>{{ __('auth.login.footer') }}</span></footer>
</body>
</html>

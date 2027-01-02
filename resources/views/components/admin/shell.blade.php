@props(['title' => null, 'breadcrumbs' => [], 'member' => false])

{{-- Page shell for the signed-in areas: sidebar, header, flash messages and shared dialogs. `member` switches the menu. --}}
@php
    $areaName = $member ? __('nav.dashboard') : __('nav.admin');

    // Some controllers flash a code instead of a sentence.
    $status = match (session('status')) {
        'profile-updated' => __('member-profile.saved'),
        'password-updated' => __('member-area.profile.password_saved'),
        'verification-link-sent' => __('A new verification link has been sent to your email address.'),
        default => session('status'),
    };
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ ($title ?? $areaName) . ' - ' . config('app.name') }}</title>

        {{-- Before first paint, so a remembered icon rail does not flash open. --}}
        <script>try { if (localStorage.getItem('admin-sidebar-rail') === '1') document.documentElement.classList.add('adm-rail'); } catch (e) {}</script>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="adm antialiased {{ $member ? 'has-tabbar' : '' }}">
        <a href="#main" class="sr-only z-[80] rounded bg-white px-4 py-2 font-semibold text-orange-800 focus:not-sr-only focus:fixed focus:left-4 focus:top-3">{{ __('admin.skip_to_content') }}</a>

        <div x-data="adminShell" @keydown.escape.window="closeDrawer()" @resize.window="window.innerWidth >= 1024 && (drawer = false)" class="lg:flex">
            <div x-show="drawer" x-cloak x-transition.opacity @click="closeDrawer()" class="fixed inset-0 z-40 bg-stone-900/50 lg:hidden print:hidden" aria-hidden="true"></div>

            <aside id="admin-sidebar" class="adm-sidebar print:hidden" :class="drawer && 'is-open'" aria-label="{{ $areaName }}">
                @include($member ? 'layouts.member-navigation' : 'layouts.admin-navigation')
            </aside>

            <div class="min-w-0 flex-1" :inert="drawer">
                @include('layouts.admin-header')

                <main id="main" tabindex="-1" class="p-4 outline-none sm:p-6 xl:p-8">
                    <div class="mx-auto max-w-screen-2xl space-y-6">
                        @if ($status)
                            <x-admin.alert type="success">{{ $status }}</x-admin.alert>
                        @endif

                        @if ($errors->any())
                            <x-admin.alert type="error" :title="__('admin.check_errors')">
                                <ul class="mt-1 list-inside list-disc space-y-0.5">
                                    @foreach (array_unique($errors->all()) as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </x-admin.alert>
                        @endif

                        {{ $slot }}
                    </div>
                </main>

                @if ($member)
                    @include('layouts.member-tabs')
                @endif
            </div>
        </div>

        <x-admin.confirm-modal />
        <div id="admin-tooltip" class="adm-tooltip print:hidden" aria-hidden="true" hidden></div>
    </body>
</html>

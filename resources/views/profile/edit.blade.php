<x-app-layout>
    <x-slot name="header">
        <h1 class="text-xl font-semibold leading-tight text-orange-800">{{ __('Profile') }}</h1>
    </x-slot>

    <div class="py-8 sm:py-10">
        <div class="mx-auto max-w-5xl space-y-6 px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-4 rounded-2xl border border-orange-200 bg-orange-50 p-5 sm:p-6">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-orange-700 text-xl font-bold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <div class="min-w-0">
                    <h2 class="break-words text-lg font-semibold text-orange-900">{{ $user->name }}</h2>
                    @if ($user->member_code)
                        <p class="mt-1 text-sm text-orange-800">{{ __('Member code') }}: {{ $user->member_code }}</p>
                    @endif
                    <p class="mt-1 text-sm text-gray-700">{{ __('member-profile.summary') }}</p>
                </div>
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-8">
                @include('profile.partials.update-profile-information-form')
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-8">
                @include('profile.partials.update-password-form')
            </div>
            <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:p-8">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>

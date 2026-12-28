<x-app-layout :title="__('Profile')" :breadcrumbs="[[__('Profile')]]">
    <x-admin.page-header :title="$user->name" :description="__('member-profile.summary')">
        <x-slot name="media"><x-admin.avatar size="lg" :name="$user->name" class="hidden sm:inline-flex" /></x-slot>
        @if ($user->member_code)
            <x-slot name="meta"><x-admin.contact-line icon="identification">{{ __('Member code') }}: {{ $user->member_code }}</x-admin.contact-line></x-slot>
        @endif
    </x-admin.page-header>

    @include('profile.partials.update-profile-information-form')
    @include('profile.partials.update-password-form')
    @include('profile.partials.delete-user-form')
</x-app-layout>

<x-admin-layout :title="__('Reset Member Password')" :breadcrumbs="[[__('Reset Member Password')]]">
    <x-admin.page-header :title="__('Reset Member Password')" :description="__('Use this for phone-only members who cannot use the self-service email reset. A one-time temporary password will be generated and the member will be required to change it on next login.')" />

    @if (session('temporaryPassword'))
        <x-admin.alert type="success" :title="__('admin.users.temporary_ready')">
            <p>{{ __('Temporary password for :name (:identifier):', ['name' => session('resetUser')->name, 'identifier' => session('resetUser')->phone ?? session('resetUser')->email]) }}</p>
            <p class="mt-2 inline-block select-all break-all rounded border border-stone-300 bg-white px-3 py-2 font-mono text-lg font-semibold">{{ session('temporaryPassword') }}</p>
            <p class="mt-2 text-xs text-stone-700">{{ __('Share this with the member through a secure channel. It will not be shown again.') }}</p>
        </x-admin.alert>
    @endif

    <x-admin.card :title="__('admin.users.reset_card')" icon="key" class="max-w-2xl">
        <form method="POST" action="{{ route('admin.users.reset-password.store') }}" class="space-y-5"
              data-confirm="{{ __('admin.users.reset_confirm') }}" data-confirm-title="{{ __('admin.users.reset_confirm_title') }}" data-confirm-button="{{ __('Generate Temporary Password') }}">
            @csrf
            <x-admin.input name="identifier" icon="user" :label="__('Phone number or email')" :placeholder="__('01XXXXXXXXX or you@example.com')" :hint="__('admin.users.reset_hint')" :value="old('identifier')" required autofocus />
            <x-admin.button type="submit" icon="key">{{ __('Generate Temporary Password') }}</x-admin.button>
        </form>
    </x-admin.card>
</x-admin-layout>

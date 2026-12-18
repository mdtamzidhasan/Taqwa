<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('Reset Member Password') }}</h1>
    </x-slot>

    <div class="max-w-lg">
        <p class="text-sm text-black">
            {{ __('Use this for phone-only members who cannot use the self-service email reset. A one-time temporary password will be generated and the member will be required to change it on next login.') }}
        </p>

        @if (session('temporaryPassword'))
            <x-alert type="success" class="mt-6">
                <p>
                    {{ __('Temporary password for :name (:identifier):', ['name' => session('resetUser')->name, 'identifier' => session('resetUser')->phone ?? session('resetUser')->email]) }}
                </p>
                <p class="mt-2 font-mono text-lg font-semibold">{{ session('temporaryPassword') }}</p>
                <p class="mt-2 text-xs text-black">
                    {{ __('Share this with the member through a secure channel. It will not be shown again.') }}
                </p>
            </x-alert>
        @endif

        @if ($errors->any())
            <x-alert type="error" class="mt-6">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </x-alert>
        @endif

        <form method="POST" action="{{ route('admin.users.reset-password.store') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <x-input-label for="identifier" :value="__('Phone number or email')" />
                <x-text-input id="identifier" name="identifier" placeholder="{{ __('01XXXXXXXXX or you@example.com') }}" class="mt-1 block w-full" :value="old('identifier')" required autofocus />
            </div>

            <x-button type="submit">{{ __('Generate Temporary Password') }}</x-button>
        </form>
    </div>
</x-admin-layout>

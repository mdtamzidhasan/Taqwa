<x-guest-layout>
    <div class="mb-4 text-sm text-black">
        {{ __('Your password was set by an administrator. Please choose a new password to continue.') }}
    </div>

    <form method="POST" action="{{ route('password.force-change.update') }}">
        @csrf
        @method('PUT')

        <div>
            <x-input-label for="current_password" :value="__('Temporary password')" />
            <x-text-input id="current_password" class="block mt-1 w-full" placeholder="{{ __('The temporary password you received') }}" type="password" name="current_password" required autofocus autocomplete="current-password" />
            <x-input-error :messages="$errors->get('current_password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password" :value="__('New password')" />
            <x-text-input id="password" class="block mt-1 w-full" placeholder="{{ __('At least 8 characters') }}" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="mt-4">
            <x-input-label for="password_confirmation" :value="__('Confirm new password')" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full" placeholder="{{ __('Type the password again') }}" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-button type="submit">
                {{ __('Update Password') }}
            </x-button>
        </div>
    </form>
</x-guest-layout>

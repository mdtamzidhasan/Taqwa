<form method="post" action="{{ route('password.update') }}">
    @csrf
    @method('put')

    <x-admin.card :title="__('Update Password')" :description="__('Ensure your account is using a long, random password to stay secure.')" icon="key">
        <div class="grid gap-5 md:grid-cols-2">
            <x-admin.input id="update_password_current_password" name="current_password" type="password" bag="updatePassword" wrap="md:col-span-2 md:max-w-[calc(50%-0.625rem)]" :label="__('Current Password')" :placeholder="__('Your current password')" autocomplete="current-password" />
            <x-admin.input id="update_password_password" name="password" type="password" bag="updatePassword" :label="__('New Password')" :placeholder="__('At least 8 characters')" autocomplete="new-password" />
            <x-admin.input id="update_password_password_confirmation" name="password_confirmation" type="password" bag="updatePassword" :label="__('Confirm Password')" :placeholder="__('Type the password again')" autocomplete="new-password" />
        </div>
        <x-slot name="footer">
            <div class="flex justify-end"><x-admin.button type="submit" variant="secondary" icon="key">{{ __('Update Password') }}</x-admin.button></div>
        </x-slot>
    </x-admin.card>
</form>

<x-admin.modal name="confirm-user-deletion" icon="trash" :show="$errors->userDeletion->isNotEmpty()"
               :title="__('Are you sure you want to delete your account?')"
               :description="__('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.')">
    <form method="post" action="{{ route('profile.destroy') }}" class="mt-4">
        @csrf
        @method('delete')

        <x-admin.input id="delete_password" name="password" type="password" bag="userDeletion" :label="__('Password')" autocomplete="current-password" />

        <div class="mt-5 flex flex-wrap justify-end gap-2">
            <x-admin.button variant="secondary" @click="$dispatch('close-modal', 'confirm-user-deletion')">{{ __('Cancel') }}</x-admin.button>
            <x-admin.button type="submit" variant="danger">{{ __('Delete Account') }}</x-admin.button>
        </div>
    </form>
</x-admin.modal>

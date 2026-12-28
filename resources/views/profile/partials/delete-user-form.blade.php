<x-admin.card :title="__('Delete Account')" icon="trash">
    <p class="max-w-3xl text-stone-600">{{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Before deleting your account, please download any data or information that you wish to retain.') }}</p>
    <x-admin.button variant="danger-outline" icon="trash" class="mt-4" x-data @click="$dispatch('open-modal', 'confirm-user-deletion')">{{ __('Delete Account') }}</x-admin.button>
</x-admin.card>

@include('profile.partials.delete-user-modal')

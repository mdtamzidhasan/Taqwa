<x-admin-layout :title="__('Edit Permission')" :breadcrumbs="[[__('Permissions'), route('admin.permissions.index')], [$permission->name]]">
    <x-admin.page-header :title="__('Edit Permission')" :description="__('admin.permissions.edit_description')" :back="route('admin.permissions.index')" :backLabel="__('admin.permissions.back')">
        @unless ($renamable)
            <x-slot name="meta"><x-admin.status value="system" /></x-slot>
        @endunless
    </x-admin.page-header>

    <form method="POST" action="{{ route('admin.permissions.update', $permission) }}" class="max-w-2xl">
        @csrf
        @method('PUT')
        <x-admin.card :title="__('admin.permissions.details')" icon="lock">
            <x-admin.input name="name" class="font-mono" :icon="$renamable ? null : 'lock'" :label="__('Permission name')" placeholder="area.action" :value="old('name', $permission->name)" required :readonly="! $renamable"
                           :hint="$renamable ? null : __('This is a system permission relied on throughout the application and cannot be renamed.')" />
            <x-slot name="footer">
                <div class="flex justify-end gap-2">
                    <x-admin.button variant="ghost" :href="route('admin.permissions.index')">{{ __('Cancel') }}</x-admin.button>
                    <x-admin.button type="submit" icon="check">{{ __('Save Changes') }}</x-admin.button>
                </div>
            </x-slot>
        </x-admin.card>
    </form>
</x-admin-layout>

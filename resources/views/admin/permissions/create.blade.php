<x-admin-layout :title="__('New Permission')" :breadcrumbs="[[__('Permissions'), route('admin.permissions.index')], [__('New Permission')]]">
    @php $hint = __('Use the "area.action" format, e.g. "reports.view". New permissions are not attached to any role automatically.'); @endphp

    <x-admin.page-header :title="__('New Permission')" :description="__('admin.permissions.create_description')" :back="route('admin.permissions.index')" :backLabel="__('admin.permissions.back')" />

    <form method="POST" action="{{ route('admin.permissions.store') }}" class="max-w-2xl">
        @csrf
        <x-admin.card :title="__('admin.permissions.details')" icon="lock">
            <x-admin.input name="name" class="font-mono" :label="__('Permission name')" placeholder="area.action" :value="old('name')" required autofocus
                           :hint="$hint" />
            <x-slot name="footer">
                <div class="flex justify-end gap-2">
                    <x-admin.button variant="ghost" :href="route('admin.permissions.index')">{{ __('Cancel') }}</x-admin.button>
                    <x-admin.button type="submit" icon="check">{{ __('Create Permission') }}</x-admin.button>
                </div>
            </x-slot>
        </x-admin.card>
    </form>
</x-admin-layout>

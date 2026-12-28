<x-admin-layout :title="__('New Role')" :breadcrumbs="[[__('Roles'), route('admin.roles.index')], [__('New Role')]]">
    <x-admin.page-header :title="__('New Role')" :description="__('admin.roles.create_description')" :back="route('admin.roles.index')" :backLabel="__('admin.roles.back')" />

    <form method="POST" action="{{ route('admin.roles.store') }}" class="space-y-6">
        @csrf

        <x-admin.card :title="__('admin.roles.details')" icon="shield">
            <x-admin.input name="name" wrap="max-w-xl" :label="__('Role name')" :placeholder="__('e.g. Finance Manager')" :value="old('name')" required autofocus />
        </x-admin.card>

        <section>
            <h2 class="text-base font-semibold">{{ __('Permissions') }}</h2>
            <p class="mb-3 mt-0.5 text-sm text-stone-600">{{ __('You can only grant permissions you hold yourself.') }}</p>
            <x-admin.permission-picker :groups="$groupedPermissions" :selected="old('permissions', [])" />
        </section>

        <x-admin.form-actions :cancel="route('admin.roles.index')">
            <x-admin.button type="submit" icon="check">{{ __('Create Role') }}</x-admin.button>
        </x-admin.form-actions>
    </form>
</x-admin-layout>

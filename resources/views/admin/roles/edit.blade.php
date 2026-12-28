<x-admin-layout :title="__('Edit Role')" :breadcrumbs="[[__('Roles'), route('admin.roles.index')], [$role->name]]">
    @php $isProtected = in_array($role->name, config('permissions.protected_roles'), true); @endphp

    <x-admin.page-header :title="__('Edit Role').': '.$role->name" :description="__('admin.roles.edit_description')" :back="route('admin.roles.index')" :backLabel="__('admin.roles.back')">
        @if ($isProtected)
            <x-slot name="meta"><x-admin.status value="protected" /></x-slot>
        @endif
    </x-admin.page-header>

    <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <x-admin.card :title="__('admin.roles.details')" icon="shield">
            <x-admin.input name="name" wrap="max-w-xl" :icon="$isProtected ? 'lock' : null" :label="__('Role name')" :placeholder="__('e.g. Finance Manager')" :value="old('name', $role->name)" required :readonly="$isProtected"
                           :hint="$isProtected ? __('This role is protected and cannot be renamed.') : null" />
        </x-admin.card>

        <section>
            <h2 class="text-base font-semibold">{{ __('Permissions') }}</h2>
            <p class="mb-3 mt-0.5 text-sm text-stone-600">{{ __('You can only grant permissions you hold yourself.') }}</p>
            <x-admin.permission-picker :groups="$groupedPermissions" :selected="old('permissions', $rolePermissionNames)" />
        </section>

        <x-admin.form-actions :cancel="route('admin.roles.index')">
            <x-admin.button type="submit" icon="check">{{ __('Save Changes') }}</x-admin.button>
        </x-admin.form-actions>
    </form>
</x-admin-layout>

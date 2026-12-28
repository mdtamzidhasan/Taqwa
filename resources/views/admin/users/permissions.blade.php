<x-admin-layout :title="__('Advanced: Direct Permissions')" :breadcrumbs="[[__('Users'), route('admin.users.index')], [$targetUser->name, route('admin.users.show', $targetUser)], [__('admin.users.direct_permissions')]]">
    <x-admin.page-header :title="__('Advanced: Direct Permissions')" :back="route('admin.users.show', $targetUser)" :backLabel="__('Back to user details')">
        <x-slot name="media"><x-admin.avatar size="lg" :name="$targetUser->name" class="hidden sm:inline-flex" /></x-slot>
        <x-slot name="meta">
            <span class="font-semibold text-stone-900">{{ $targetUser->name }}</span>
            @if ($targetUser->phone)<x-admin.contact-line icon="phone">{{ $targetUser->phone }}</x-admin.contact-line>@endif
        </x-slot>
    </x-admin.page-header>

    <x-admin.alert type="warning">
        {{ __('Direct permissions bypass roles entirely and are hard to audit at a glance. Prefer assigning a role whenever possible — use this only for a genuine one-off exception.') }}
    </x-admin.alert>

    <x-admin.card :title="__('admin.users.via_roles')" icon="shield">
        <div class="flex flex-wrap gap-1.5">
            @forelse ($rolePermissionNames as $name)
                <x-admin.badge class="font-mono !font-medium">{{ $name }}</x-admin.badge>
            @empty
                <span class="text-stone-600">{{ __('none') }}</span>
            @endforelse
        </div>
    </x-admin.card>

    <form method="POST" action="{{ route('admin.users.permissions.update', $targetUser) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <section>
            <h2 class="mb-3 text-base font-semibold">{{ __('admin.users.grant_direct') }}</h2>
            <x-admin.permission-picker :groups="$groupedPermissions" :selected="old('permissions', $directPermissionNames)" />
        </section>

        <x-admin.form-actions :cancel="route('admin.users.show', $targetUser)">
            <x-admin.button type="submit" icon="check">{{ __('Save Direct Permissions') }}</x-admin.button>
        </x-admin.form-actions>
    </form>
</x-admin-layout>

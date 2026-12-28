<x-admin-layout :title="__('Manage Roles')" :breadcrumbs="[[__('Users'), route('admin.users.index')], [$targetUser->name, route('admin.users.show', $targetUser)], [__('Roles')]]">
    <x-admin.page-header :title="__('Manage Roles')" :back="route('admin.users.show', $targetUser)" :backLabel="__('Back to user details')">
        <x-slot name="media"><x-admin.avatar size="lg" :name="$targetUser->name" class="hidden sm:inline-flex" /></x-slot>
        <x-slot name="meta">
            <span class="font-semibold text-stone-900">{{ $targetUser->name }}</span>
            @if ($targetUser->phone)<x-admin.contact-line icon="phone">{{ $targetUser->phone }}</x-admin.contact-line>@endif
            @if ($targetUser->email)<x-admin.contact-line icon="envelope">{{ $targetUser->email }}</x-admin.contact-line>@endif
        </x-slot>
        <x-slot name="actions">
            <x-admin.button variant="secondary" icon="lock" :href="route('admin.users.permissions.edit', $targetUser)">{{ __('Advanced: assign direct permissions to this user') }}</x-admin.button>
        </x-slot>
    </x-admin.page-header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.users.roles.update', $targetUser) }}" class="min-w-0 lg:col-span-2">
            @csrf
            @method('PUT')

            <x-admin.card :title="__('admin.users.roles_card')" :description="__('A member may hold more than one role. Permissions are granted through roles wherever possible.')" icon="shield">
                <fieldset class="grid gap-3 sm:grid-cols-2">
                    <legend class="sr-only">{{ __('Roles') }}</legend>
                    @foreach ($roles as $role)
                        <label class="flex min-h-[48px] cursor-pointer items-center gap-3 rounded border border-stone-300 px-4 py-2 hover:border-stone-400 hover:bg-stone-50 has-[:checked]:border-orange-700 has-[:checked]:bg-orange-50">
                            <input type="checkbox" name="roles[]" value="{{ $role->id }}" class="adm-check" @checked(in_array($role->id, old('roles', $userRoleIds)))>
                            <span class="min-w-0 flex-1 break-words font-medium">{{ $role->name }}</span>
                            @if (in_array($role->name, config('permissions.protected_roles'), true))
                                <x-admin.status value="protected" />
                            @endif
                        </label>
                    @endforeach
                </fieldset>
                <x-slot name="footer">
                    <div class="flex justify-end"><x-admin.button type="submit" icon="check">{{ __('Save Roles') }}</x-admin.button></div>
                </x-slot>
            </x-admin.card>
        </form>

        <x-admin.card :title="__('Effective Permissions')" :description="__('Combined result of roles and any direct permissions.')" icon="lock" flush>
            <ul class="max-h-96 divide-y divide-stone-200 overflow-y-auto" tabindex="0" aria-label="{{ __('Effective Permissions') }}">
                @forelse ($effectivePermissions as $permissionName)
                    <li class="flex items-center justify-between gap-3 px-5 py-2">
                        <span class="min-w-0 break-all font-mono text-xs">{{ $permissionName }}</span>
                        @if (in_array($permissionName, $directPermissionNames->all(), true))
                            <x-admin.badge>{{ __('direct') }}</x-admin.badge>
                        @endif
                    </li>
                @empty
                    <li class="px-5 py-6 text-center text-stone-600">{{ __('No permissions.') }}</li>
                @endforelse
            </ul>
        </x-admin.card>
    </div>
</x-admin-layout>

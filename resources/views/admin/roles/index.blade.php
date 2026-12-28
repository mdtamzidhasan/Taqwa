<x-admin-layout :title="__('Roles')" :breadcrumbs="[[__('Roles')]]">
    @php
        [$protectedRoles, $otherRoles] = $roles->partition(fn ($role) => in_array($role->name, config('permissions.protected_roles'), true));
    @endphp

    <x-admin.page-header :title="__('Roles')" :description="__('admin.roles.description')">
        <x-slot name="actions">
            @can('create', \Spatie\Permission\Models\Role::class)
                <x-admin.button icon="plus" :href="route('admin.roles.create')">{{ __('New Role') }}</x-admin.button>
            @endcan
        </x-slot>
    </x-admin.page-header>

    @foreach ([[__('admin.roles.protected'), $protectedRoles, true], [__('admin.roles.other'), $otherRoles, false]] as [$heading, $group, $isProtected])
        @continue($group->isEmpty())
        <section>
            <h2 class="mb-3 flex items-center gap-2 text-base font-semibold">{{ $heading }}<x-admin.badge>{{ $group->count() }}</x-admin.badge></h2>
            <ul class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($group as $role)
                    <li class="flex min-w-0 flex-col rounded-lg border border-stone-200 bg-white p-5 shadow-sm">
                        <div class="flex items-start gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded bg-stone-100 text-stone-600"><x-icon :name="$isProtected ? 'lock' : 'shield'" /></span>
                            <div class="min-w-0 flex-1">
                                <h3 class="break-words font-semibold">{{ $role->name }}</h3>
                                @if ($isProtected)<x-admin.status value="protected" class="mt-1" />@endif
                            </div>
                        </div>
                        <div class="mt-4 flex flex-wrap gap-x-5 gap-y-1">
                            <x-admin.contact-line icon="lock">{{ trans_choice('admin.roles.permissions_count', $role->permissions_count, ['count' => $role->permissions_count]) }}</x-admin.contact-line>
                            <x-admin.contact-line icon="users">{{ trans_choice('admin.roles.users_count', $role->users_count, ['count' => $role->users_count]) }}</x-admin.contact-line>
                        </div>
                        <div class="mt-auto pt-4">
                            <x-admin.row-actions :name="$role->name">
                                @can('update', $role)
                                    <x-admin.button variant="secondary" size="sm" icon="edit" :href="route('admin.roles.edit', $role)">{{ __('Edit') }}<span class="sr-only">{{ $role->name }}</span></x-admin.button>
                                @endcan
                                <x-slot name="menu">
                                    @can('delete', $role)
                                        <form method="POST" action="{{ route('admin.roles.destroy', $role) }}"
                                              data-confirm="{{ __('admin.roles.delete_confirm', ['name' => $role->name]) }}" data-confirm-title="{{ __('admin.roles.delete_title') }}" data-confirm-button="{{ __('Delete') }}">
                                            @csrf
                                            @method('DELETE')
                                            <x-admin.dropdown-item icon="trash" danger>{{ __('Delete') }}</x-admin.dropdown-item>
                                        </form>
                                    @endcan
                                </x-slot>
                            </x-admin.row-actions>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</x-admin-layout>

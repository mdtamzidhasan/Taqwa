<x-admin-layout :title="__('Users')" :breadcrumbs="[[__('Users')]]">
    <x-admin.page-header :title="__('Users')" :description="__('admin.users.description')" />

    <x-admin.filter-bar :action="route('admin.users.index')" :active="request()->filled('search') || request()->filled('type')">
        <x-admin.input name="search" icon="search" wrap="w-full sm:w-auto sm:flex-1 sm:basis-64" :label="__('Search')" :value="request('search')" :placeholder="__('Search by name, phone, email or member code')" />
        <x-admin.select name="type" wrap="w-full sm:w-48" :label="__('admin.member_types.title')">
            <option value="">{{ __('All') }}</option>
            @foreach (\App\Enums\MemberType::cases() as $type)
                <option value="{{ $type->value }}" @selected(request('type') === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </x-admin.select>
    </x-admin.filter-bar>

    <x-admin.card flush>
        @if ($users->isEmpty())
            <x-admin.empty-state icon="users" :title="__('admin.users.no_results')" :description="__('admin.users.no_results_hint')" />
        @else
            <x-admin.table :caption="__('Users')">
                <x-slot name="head">
                    <x-admin.th>{{ __('Name') }}</x-admin.th>
                    <x-admin.th>{{ __('Phone / Email') }}</x-admin.th>
                    <x-admin.th>{{ __('admin.member_types.title') }}</x-admin.th>
                    <x-admin.th>{{ __('Roles') }}</x-admin.th>
                    <x-admin.th align="right"><span class="sr-only">{{ __('admin.actions') }}</span></x-admin.th>
                </x-slot>
                @foreach ($users as $user)
                    <tr role="row">
                        <x-admin.td primary>
                            <div class="flex items-center gap-3">
                                <x-admin.avatar :name="$user->name" />
                                <a href="{{ route('admin.users.show', $user) }}" class="min-w-0 rounded font-semibold hover:text-orange-800 hover:underline">{{ $user->name }}</a>
                            </div>
                        </x-admin.td>
                        <x-admin.td :label="__('Phone / Email')">
                            <div class="flex flex-col items-end gap-0.5 md:items-start">
                                @if ($user->phone)<x-admin.contact-line icon="phone">{{ $user->phone }}</x-admin.contact-line>@endif
                                @if ($user->email)<x-admin.contact-line icon="envelope">{{ $user->email }}</x-admin.contact-line>@endif
                            </div>
                        </x-admin.td>
                        <x-admin.td :label="__('admin.member_types.title')">{{ $user->member_type->label() }}</x-admin.td>
                        <x-admin.td :label="__('Roles')">
                            <div class="flex flex-wrap justify-end gap-1 md:justify-start">
                                @forelse ($user->roles as $role)
                                    <x-admin.badge icon="shield">{{ $role->name }}</x-admin.badge>
                                @empty
                                    <span class="text-stone-600">{{ __('None') }}</span>
                                @endforelse
                            </div>
                        </x-admin.td>
                        <x-admin.td actions>
                            <x-admin.row-actions :name="$user->name">
                                <x-admin.button variant="secondary" size="sm" icon="eye" :href="route('admin.users.show', $user)">{{ __('View') }}<span class="sr-only">{{ $user->name }}</span></x-admin.button>
                                <x-slot name="menu">
                                    @can('user.assign-role')
                                        <x-admin.dropdown-item icon="shield" :href="route('admin.users.roles.edit', $user)">{{ __('Roles') }}</x-admin.dropdown-item>
                                    @endcan
                                    @can('permission.manage')
                                        <x-admin.dropdown-item icon="lock" :href="route('admin.users.permissions.edit', $user)">{{ __('Advanced') }}</x-admin.dropdown-item>
                                    @endcan
                                </x-slot>
                            </x-admin.row-actions>
                        </x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>
        @endif
    </x-admin.card>

    <x-admin.pagination :paginator="$users" />
</x-admin-layout>

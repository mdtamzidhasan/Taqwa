<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-sand-900">{{ __('Users') }}</h1>
    </x-slot>

    <form method="GET" class="mb-4 max-w-md">
        <x-text-input name="search" class="block w-full" :value="request('search')" placeholder="{{ __('Search by name, phone, email or member code') }}" />
    </form>

    <div class="bg-white border border-sand-200 rounded-xl overflow-hidden">
        <table class="min-w-full divide-y divide-sand-200 text-sm">
            <thead class="bg-sand-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Name') }}</th>
                    <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Phone / Email') }}</th>
                    <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Roles') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand-100">
                @foreach ($users as $user)
                    <tr>
                        <td class="px-4 py-3 font-medium text-sand-900">{{ $user->name }}</td>
                        <td class="px-4 py-3 text-sand-600">{{ $user->phone }} @if ($user->email) &middot; {{ $user->email }} @endif</td>
                        <td class="px-4 py-3">
                            @forelse ($user->roles as $role)
                                <x-badge color="green" class="mr-1">{{ $role->name }}</x-badge>
                            @empty
                                <span class="text-sand-400">{{ __('None') }}</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3 text-right space-x-3">
                            @can('user.assign-role')
                                <a href="{{ route('admin.users.roles.edit', $user) }}" class="text-primary-700 hover:text-primary-800 font-medium">{{ __('Roles') }}</a>
                            @endcan
                            @can('permission.manage')
                                <a href="{{ route('admin.users.permissions.edit', $user) }}" class="text-sand-500 hover:text-sand-700">{{ __('Advanced') }}</a>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $users->links() }}
    </div>
</x-admin-layout>

<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('Users') }}</h1>
    </x-slot>

    @if (session('status'))
        <x-alert type="success" class="mb-4">{{ session('status') }}</x-alert>
    @endif

    <form method="GET" class="mb-4 max-w-md">
        <x-text-input name="search" class="block w-full" :value="request('search')" placeholder="{{ __('Search by name, phone, email or member code') }}" />
    </form>

    <div class="bg-white border border-gray-200 rounded-xl overflow-x-auto">
        <table class="data-table min-w-full divide-y divide-gray-200 text-sm">
            <thead>
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-black">{{ __('Name') }}</th>
                    <th class="px-4 py-3 text-left font-medium text-black">{{ __('Phone / Email') }}</th>
                    <th class="px-4 py-3 text-left font-medium text-black">{{ __('Roles') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach ($users as $user)
                    <tr>
                        <td class="px-4 py-3 font-medium">
                            <a href="{{ route('admin.users.show', $user) }}" class="text-black hover:text-orange-700 hover:underline">{{ $user->name }}</a>
                        </td>
                        <td class="px-4 py-3 text-black">{{ $user->phone }} @if ($user->email) &middot; {{ $user->email }} @endif</td>
                        <td class="px-4 py-3">
                            @forelse ($user->roles as $role)
                                <x-badge color="green" class="mr-1">{{ $role->name }}</x-badge>
                            @empty
                                <span class="text-black">{{ __('None') }}</span>
                            @endforelse
                        </td>
                        <td class="px-4 py-3 text-right space-x-3 whitespace-nowrap">
                            <a href="{{ route('admin.users.show', $user) }}" class="text-black hover:text-orange-700 font-medium">{{ __('View') }}</a>
                            @can('user.assign-role')
                                <a href="{{ route('admin.users.roles.edit', $user) }}" class="text-orange-700 hover:text-orange-800 font-medium">{{ __('Roles') }}</a>
                            @endcan
                            @can('permission.manage')
                                <a href="{{ route('admin.users.permissions.edit', $user) }}" class="text-black hover:text-orange-700">{{ __('Advanced') }}</a>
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

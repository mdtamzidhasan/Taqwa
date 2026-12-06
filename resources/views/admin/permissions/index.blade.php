<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('Permissions') }}</h1>
    </x-slot>

    @if (session('status'))
        <x-alert type="success" class="mb-6">{{ session('status') }}</x-alert>
    @endif

    <div class="flex justify-end mb-4">
        @can('create', \Spatie\Permission\Models\Permission::class)
            <a href="{{ route('admin.permissions.create') }}">
                <x-button type="button">{{ __('New Permission') }}</x-button>
            </a>
        @endcan
    </div>

    <div class="space-y-6">
        @foreach ($groups as $groupName => $permissionNames)
            <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
                <div class="data-table-title px-4 py-3 text-sm">{{ $groupName }}</div>
                <table class="data-table min-w-full divide-y divide-gray-100 text-sm">
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($permissions->whereIn('name', $permissionNames) as $permission)
                            <tr>
                                <td class="px-4 py-3 font-mono text-black">
                                    {{ $permission->name }}
                                    @if (in_array($permission->name, $protected, true))
                                        <x-badge color="yellow" class="ml-1">{{ __('System') }}</x-badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-black">{{ __(':count roles', ['count' => $permission->roles_count]) }}</td>
                                <td class="px-4 py-3 text-right">
                                    @can('update', $permission)
                                        <a href="{{ route('admin.permissions.edit', $permission) }}" class="text-orange-700 hover:text-orange-800 font-medium">{{ __('Edit') }}</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach

        @php $ungrouped = $permissions->whereNotIn('name', collect($groups)->flatten()->all()); @endphp
        @if ($ungrouped->isNotEmpty())
            <div class="bg-white border border-gray-200 rounded-xl overflow-hidden">
                <div class="data-table-title px-4 py-3 text-sm">{{ __('Custom') }}</div>
                <table class="data-table min-w-full divide-y divide-gray-100 text-sm">
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($ungrouped as $permission)
                            <tr>
                                <td class="px-4 py-3 font-mono text-black">{{ $permission->name }}</td>
                                <td class="px-4 py-3 text-black">{{ __(':count roles', ['count' => $permission->roles_count]) }}</td>
                                <td class="px-4 py-3 text-right">
                                    @can('update', $permission)
                                        <a href="{{ route('admin.permissions.edit', $permission) }}" class="text-orange-700 hover:text-orange-800 font-medium">{{ __('Edit') }}</a>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-admin-layout>

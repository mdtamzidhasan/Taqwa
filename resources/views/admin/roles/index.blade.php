<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-sand-900">{{ __('Roles') }}</h1>
    </x-slot>

    @if (session('status'))
        <x-alert type="success" class="mb-6">{{ session('status') }}</x-alert>
    @endif

    @if ($errors->any())
        <x-alert type="error" class="mb-6">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </x-alert>
    @endif

    <div class="flex justify-end mb-4">
        @can('create', \Spatie\Permission\Models\Role::class)
            <a href="{{ route('admin.roles.create') }}">
                <x-button type="button">{{ __('New Role') }}</x-button>
            </a>
        @endcan
    </div>

    <div class="bg-white border border-sand-200 rounded-xl overflow-hidden">
        <table class="min-w-full divide-y divide-sand-200 text-sm">
            <thead class="bg-sand-50">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Name') }}</th>
                    <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Permissions') }}</th>
                    <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Users') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-sand-100">
                @foreach ($roles as $role)
                    <tr>
                        <td class="px-4 py-3 font-medium text-sand-900">
                            {{ $role->name }}
                            @if (in_array($role->name, config('permissions.protected_roles'), true))
                                <x-badge color="yellow" class="ml-1">{{ __('Protected') }}</x-badge>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sand-600">{{ $role->permissions_count }}</td>
                        <td class="px-4 py-3 text-sand-600">{{ $role->users_count }}</td>
                        <td class="px-4 py-3 text-right space-x-3">
                            @can('update', $role)
                                <a href="{{ route('admin.roles.edit', $role) }}" class="text-primary-700 hover:text-primary-800 font-medium">{{ __('Edit') }}</a>
                            @endcan
                            @can('delete', $role)
                                <form method="POST" action="{{ route('admin.roles.destroy', $role) }}" class="inline" onsubmit="return confirm('{{ __('Delete this role?') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-700 hover:text-red-800 font-medium">{{ __('Delete') }}</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-admin-layout>

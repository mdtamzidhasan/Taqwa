<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('Manage Roles') }}: {{ $targetUser->name }}</h1>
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

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2">
            <form method="POST" action="{{ route('admin.users.roles.update', $targetUser) }}" class="bg-white border border-gray-200 rounded-xl p-6 space-y-4">
                @csrf
                @method('PUT')

                <p class="text-sm text-black">
                    {{ __('A member may hold more than one role. Permissions are granted through roles wherever possible.') }}
                </p>

                <div class="space-y-2">
                    @foreach ($roles as $role)
                        @php $isProtected = in_array($role->name, config('permissions.protected_roles'), true); @endphp
                        <label class="flex items-center gap-2 text-sm text-black">
                            <input
                                type="checkbox"
                                name="roles[]"
                                value="{{ $role->id }}"
                                class="rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500"
                                @checked(in_array($role->id, old('roles', $userRoleIds), true))
                            >
                            {{ $role->name }}
                            @if ($isProtected)
                                <x-badge color="yellow">{{ __('Protected') }}</x-badge>
                            @endif
                        </label>
                    @endforeach
                </div>

                <x-button type="submit">{{ __('Save Roles') }}</x-button>
            </form>

            <div class="mt-6">
                <a href="{{ route('admin.users.permissions.edit', $targetUser) }}" class="text-sm text-black hover:text-orange-700">
                    {{ __('Advanced: assign direct permissions to this user') }} &rarr;
                </a>
            </div>
        </div>

        <div class="bg-white border border-gray-200 rounded-xl p-6">
            <h2 class="font-semibold text-black text-sm">{{ __('Effective Permissions') }}</h2>
            <p class="text-xs text-black mt-1">{{ __('Combined result of roles and any direct permissions.') }}</p>

            <ul class="mt-4 space-y-1 text-sm font-mono max-h-96 overflow-y-auto">
                @forelse ($effectivePermissions as $permissionName)
                    <li class="text-black">
                        {{ $permissionName }}
                        @if (in_array($permissionName, $directPermissionNames->all(), true))
                            <span class="text-xs text-black">({{ __('direct') }})</span>
                        @endif
                    </li>
                @empty
                    <li class="text-black">{{ __('No permissions.') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-admin-layout>

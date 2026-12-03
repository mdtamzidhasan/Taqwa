<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-sand-900">{{ __('Advanced: Direct Permissions') }}: {{ $targetUser->name }}</h1>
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

    <x-alert type="warning" class="mb-6">
        {{ __('Direct permissions bypass roles entirely and are hard to audit at a glance. Prefer assigning a role whenever possible — use this only for a genuine one-off exception.') }}
    </x-alert>

    <div class="bg-sand-50 border border-sand-200 rounded-xl p-4 mb-6 text-sm text-sand-600">
        <span class="font-medium text-sand-800">{{ __('Already granted via roles:') }}</span>
        @forelse ($rolePermissionNames as $name)
            <span class="font-mono">{{ $name }}</span>@if (! $loop->last), @endif
        @empty
            {{ __('none') }}
        @endforelse
    </div>

    <form method="POST" action="{{ route('admin.users.permissions.update', $targetUser) }}" class="space-y-6 max-w-3xl">
        @csrf
        @method('PUT')

        <x-permission-checkboxes :groups="$groupedPermissions" :selected="old('permissions', $directPermissionNames)" />

        <x-button type="submit" variant="danger">{{ __('Save Direct Permissions') }}</x-button>
    </form>
</x-admin-layout>

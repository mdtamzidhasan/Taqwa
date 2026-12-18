<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('Edit Role') }}: {{ $role->name }}</h1>
    </x-slot>

    @if ($errors->any())
        <x-alert type="error" class="mb-6">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </x-alert>
    @endif

    @php $isProtected = in_array($role->name, config('permissions.protected_roles'), true); @endphp

    <form method="POST" action="{{ route('admin.roles.update', $role) }}" class="space-y-6 max-w-3xl">
        @csrf
        @method('PUT')

        <div>
            <x-input-label for="name" :value="__('Role name')" />
            <x-text-input id="name" name="name" placeholder="{{ __('e.g. Finance Manager') }}" class="mt-1 block w-full" :value="old('name', $role->name)" required @readonly($isProtected) />
            @if ($isProtected)
                <p class="text-xs text-black mt-1">{{ __('This role is protected and cannot be renamed.') }}</p>
            @endif
        </div>

        <div>
            <x-input-label :value="__('Permissions')" />
            <p class="text-xs text-black mb-2">{{ __('You can only grant permissions you hold yourself.') }}</p>
            <x-permission-checkboxes :groups="$groupedPermissions" :selected="old('permissions', $rolePermissionNames)" />
        </div>

        <x-button type="submit">{{ __('Save Changes') }}</x-button>
    </form>
</x-admin-layout>

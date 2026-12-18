<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('New Role') }}</h1>
    </x-slot>

    @if ($errors->any())
        <x-alert type="error" class="mb-6">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </x-alert>
    @endif

    <form method="POST" action="{{ route('admin.roles.store') }}" class="space-y-6 max-w-3xl">
        @csrf

        <div>
            <x-input-label for="name" :value="__('Role name')" />
            <x-text-input id="name" name="name" placeholder="{{ __('e.g. Finance Manager') }}" class="mt-1 block w-full" :value="old('name')" required autofocus />
        </div>

        <div>
            <x-input-label :value="__('Permissions')" />
            <p class="text-xs text-black mb-2">{{ __('You can only grant permissions you hold yourself.') }}</p>
            <x-permission-checkboxes :groups="$groupedPermissions" :selected="old('permissions', [])" />
        </div>

        <x-button type="submit">{{ __('Create Role') }}</x-button>
    </form>
</x-admin-layout>

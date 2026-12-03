<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-sand-900">{{ __('New Permission') }}</h1>
    </x-slot>

    @if ($errors->any())
        <x-alert type="error" class="mb-6">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </x-alert>
    @endif

    <form method="POST" action="{{ route('admin.permissions.store') }}" class="space-y-6 max-w-lg">
        @csrf

        <div>
            <x-input-label for="name" :value="__('Permission name')" />
            <x-text-input id="name" name="name" class="mt-1 block w-full font-mono" :value="old('name')" placeholder="area.action" required autofocus />
            <p class="text-xs text-sand-500 mt-1">
                {{ __('Use the "area.action" format, e.g. "reports.view". New permissions are not attached to any role automatically.') }}
            </p>
        </div>

        <x-button type="submit">{{ __('Create Permission') }}</x-button>
    </form>
</x-admin-layout>

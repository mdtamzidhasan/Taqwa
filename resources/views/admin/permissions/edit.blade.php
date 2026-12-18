<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('Edit Permission') }}</h1>
    </x-slot>

    @if ($errors->any())
        <x-alert type="error" class="mb-6">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </x-alert>
    @endif

    <form method="POST" action="{{ route('admin.permissions.update', $permission) }}" class="space-y-6 max-w-lg">
        @csrf
        @method('PUT')

        <div>
            <x-input-label for="name" :value="__('Permission name')" />
            <x-text-input id="name" name="name" placeholder="area.action" class="mt-1 block w-full font-mono" :value="old('name', $permission->name)" required @readonly(! $renamable) />
            @unless ($renamable)
                <p class="text-xs text-black mt-1">{{ __('This is a system permission relied on throughout the application and cannot be renamed.') }}</p>
            @endunless
        </div>

        <x-button type="submit">{{ __('Save Changes') }}</x-button>
    </form>
</x-admin-layout>

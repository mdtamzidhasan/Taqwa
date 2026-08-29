<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-sand-900">{{ __('nav.dashboard') }}</h1>
    </x-slot>

    <x-empty-state
        :title="__('Administration dashboard')"
        :description="__('Membership, content, and donation management tools will appear here in later steps.')"
    />
</x-admin-layout>

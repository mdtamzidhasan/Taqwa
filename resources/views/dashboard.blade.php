<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-sand-800 leading-tight">
            {{ __('nav.dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-xl border border-sand-200">
                <div class="p-6 text-sand-900">
                    {{ __("You're logged in!") }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

<x-public-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <h1 class="text-2xl font-semibold text-primary-900">{{ __('nav.programs') }}</h1>

        <div class="mt-8">
            <x-empty-state
                :title="__('No published programs yet')"
                :description="__('Approved programs will be listed here once published.')"
            />
        </div>
    </div>
</x-public-layout>

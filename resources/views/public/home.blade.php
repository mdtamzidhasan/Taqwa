<x-public-layout>
    <section class="bg-primary-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 text-center">
            <h1 class="text-3xl sm:text-4xl font-semibold text-primary-900">
                {{ __('nav.app_name') }}
            </h1>
            <p class="mt-4 text-sand-700 max-w-2xl mx-auto">
                {{ __('Supporting families and communities across Bangladesh through transparent, dignified welfare programs.') }}
            </p>
            <div class="mt-8 flex justify-center gap-4">
                <a href="{{ route('donations.create') }}" class="inline-flex items-center px-6 py-3 rounded-lg text-sm font-medium text-white bg-primary-700 hover:bg-primary-800 shadow-sm">
                    {{ __('nav.donate') }}
                </a>
                <a href="{{ route('programs.index') }}" class="inline-flex items-center px-6 py-3 rounded-lg text-sm font-medium text-primary-800 bg-white border border-primary-200 hover:bg-primary-50">
                    {{ __('nav.programs') }}
                </a>
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <x-empty-state
            :title="__('Programs coming soon')"
            :description="__('Published programs will appear here once the content team adds them.')"
        />
    </section>
</x-public-layout>

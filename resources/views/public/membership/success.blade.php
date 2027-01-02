<x-public-layout>
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-10 text-center lg:py-16">
        <div class="mx-auto h-12 w-12 rounded-full bg-orange-700 flex items-center justify-center">
            <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </div>

        <h1 class="mt-4 text-2xl font-semibold text-black">{{ __('Application submitted') }}</h1>
        <p class="mt-2 text-black">
            {{ __('Thank you for applying. Your application will be reviewed by our team.') }}
        </p>

        <div class="mt-6 inline-flex flex-col items-center rounded-xl border border-gray-200 bg-white px-6 py-4">
            <span class="text-xs text-black uppercase tracking-wide">{{ __('Your application number') }}</span>
            <span class="mt-1 text-lg font-semibold text-black">{{ $applicationNumber }}</span>
        </div>

        <p class="mt-4 text-sm text-black">
            {{ __('You can check your application status anytime with your phone number and date of birth.') }}
        </p>

        <div class="mt-6">
            <a href="{{ route('membership.status') }}" class="inline-flex items-center justify-center text-sm font-medium text-orange-700 hover:text-orange-800 max-sm:min-h-[48px] max-sm:w-full max-sm:rounded-full max-sm:bg-orange-700 max-sm:text-base max-sm:font-semibold max-sm:text-white max-sm:hover:bg-orange-800 max-sm:hover:text-white">
                {{ __('Check application status') }} &rarr;
            </a>
        </div>
    </div>
</x-public-layout>

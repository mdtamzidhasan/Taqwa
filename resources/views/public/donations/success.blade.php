<x-public-layout :title="__('nav.donate')">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 py-16 text-center">
        <div class="mx-auto h-12 w-12 rounded-full bg-primary-100 flex items-center justify-center">
            <svg class="h-6 w-6 text-primary-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
        </div>

        <h1 class="mt-4 text-2xl font-semibold text-primary-900">{{ __('public.donations.thank_you_title') }}</h1>
        <p class="mt-2 text-sand-700">
            {{ __('public.donations.thank_you_body') }}
        </p>

        <div class="mt-6 inline-flex flex-col items-center rounded-xl border border-sand-200 bg-sand-50 px-6 py-4">
            <span class="text-xs text-sand-500 uppercase tracking-wide">{{ __('public.donations.reference_number') }}</span>
            <span class="mt-1 text-lg font-semibold text-primary-800">{{ $donation->donation_number }}</span>
        </div>

        <div class="mt-6">
            <a href="{{ route('home') }}" class="text-sm font-medium text-primary-700 hover:text-primary-800">
                {{ __('public.donations.return_home') }}
            </a>
        </div>
    </div>
</x-public-layout>

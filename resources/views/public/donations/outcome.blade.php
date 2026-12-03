<x-public-layout :title="__('nav.donate')">
    <div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8 py-16 text-center">
        @if ($donation->status->value === 'paid')
            <div class="mx-auto h-12 w-12 rounded-full bg-primary-100 flex items-center justify-center">
                <svg class="h-6 w-6 text-primary-700" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>

            <h1 class="mt-4 text-2xl font-semibold text-primary-900">{{ __('public.donations.outcome_paid_title') }}</h1>
            <p class="mt-2 text-sand-700">{{ __('public.donations.outcome_paid_body') }}</p>

            <div class="mt-6 rounded-xl border border-sand-200 p-6 text-left text-sm space-y-3" id="receipt">
                <div class="flex justify-between">
                    <span class="text-sand-500">{{ __('public.donations.donation_number') }}</span>
                    <span class="font-semibold text-primary-800">{{ $donation->donation_number }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sand-500">{{ __('public.donations.category_label') }}</span>
                    <span class="text-sand-900">{{ $donation->donationCategory?->trans('name') ?? '—' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sand-500">{{ __('public.donations.amount') }}</span>
                    <span class="text-sand-900">{{ \App\Support\Money::format($donation->amount) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sand-500">{{ __('public.donations.transaction_id') }}</span>
                    <span class="text-sand-900">{{ $transaction?->transaction_id ?? '—' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-sand-500">{{ __('public.donations.payment_time') }}</span>
                    <span class="text-sand-900">{{ $donation->paid_at ? \App\Support\LocalizedDate::format($donation->paid_at, pattern: 'j F, Y, g:i A') : '—' }}</span>
                </div>
            </div>

            <div class="mt-6 flex flex-col items-center gap-2 print:hidden">
                <button type="button" onclick="window.print()" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-primary-800 bg-white border border-primary-200 hover:bg-primary-50">
                    {{ __('public.donations.print_receipt') }}
                </button>

                @if ($donation->donor_email)
                    <p class="text-xs text-sand-500">{{ __('public.donations.email_receipt_note') }}</p>
                @endif

                <a href="{{ route('home') }}" class="mt-2 text-sm font-medium text-primary-700 hover:text-primary-800">
                    {{ __('public.donations.return_home') }}
                </a>
            </div>
        @elseif ($transaction?->status->value === 'cancelled')
            <div class="mx-auto h-12 w-12 rounded-full bg-sand-100 flex items-center justify-center">
                <svg class="h-6 w-6 text-sand-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>

            <h1 class="mt-4 text-2xl font-semibold text-sand-900">{{ __('public.donations.outcome_cancelled_title') }}</h1>
            <p class="mt-2 text-sand-700">{{ __('public.donations.outcome_cancelled_body') }}</p>

            <form method="POST" action="{{ $retryUrl }}" class="mt-6">
                @csrf
                <x-button type="submit">{{ __('public.donations.try_again') }}</x-button>
            </form>
        @elseif ($transaction?->status->value === 'failed')
            <div class="mx-auto h-12 w-12 rounded-full bg-red-100 flex items-center justify-center">
                <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>

            <h1 class="mt-4 text-2xl font-semibold text-red-700">{{ __('public.donations.outcome_failed_title') }}</h1>
            <p class="mt-2 text-sand-700">{{ __('public.donations.outcome_failed_body') }}</p>

            <form method="POST" action="{{ $retryUrl }}" class="mt-6">
                @csrf
                <x-button type="submit">{{ __('public.donations.try_again') }}</x-button>
            </form>
        @else
            <h1 class="mt-4 text-2xl font-semibold text-primary-900">{{ __('public.donations.outcome_pending_title') }}</h1>
            <p class="mt-2 text-sand-700">{{ __('public.donations.outcome_pending_body') }}</p>
        @endif
    </div>
</x-public-layout>

<x-public-layout :title="__('nav.donate')">
    <div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8 py-10 text-center lg:py-16">
        @if (in_array($donation->status->value, ['paid', 'refunded']))
            @if ($donation->status->value === 'refunded')<p class="font-bold">{{ __('This donation has been refunded.') }}</p>@endif
            <div class="mx-auto h-12 w-12 rounded-full bg-orange-700 flex items-center justify-center">
                <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>

            <h1 class="mt-4 text-2xl font-semibold text-black">{{ __('public.donations.outcome_paid_title') }}</h1>
            <p class="mt-2 text-black">{{ __('public.donations.outcome_paid_body') }}</p>

            @if($donation->program_title)<p class="mt-4 font-semibold">{{ __('programs.program') }}: {{ $donation->program_title }}</p>@endif
            <div class="mt-6 rounded-xl border border-gray-200 p-6 text-left text-sm space-y-3" id="receipt">
                <div class="flex justify-between">
                    <span class="text-black">{{ __('public.donations.donation_number') }}</span>
                    <span class="font-semibold text-black">{{ $donation->donation_number }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-black">{{ __('public.donations.category_label') }}</span>
                    <span class="text-black">{{ $donation->donationCategory?->trans('name') ?? '—' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-black">{{ __('public.donations.amount') }}</span>
                    <span class="text-black">{{ \App\Support\Money::format($donation->amount) }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-black">{{ __('public.donations.transaction_id') }}</span>
                    <span class="text-black">{{ $transaction?->transaction_id ?? '—' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-black">{{ __('public.donations.payment_time') }}</span>
                    <span class="text-black">{{ $donation->paid_at ? \App\Support\LocalizedDate::format($donation->paid_at, pattern: $donation->isManualPayment() ? 'j F, Y' : 'j F, Y, g:i A') : '—' }}</span>
                </div>
            </div>

            <div class="mt-6 flex flex-col items-center gap-2 print:hidden">
                <button type="button" onclick="window.print()" class="inline-flex items-center px-4 py-2 rounded-full text-sm font-bold text-black bg-white border border-black hover:bg-black hover:text-white">
                    {{ __('public.donations.print_receipt') }}
                </button>

                @if ($donation->donor_email)
                    <p class="text-xs text-black">{{ __('public.donations.email_receipt_note') }}</p>
                @endif

                <a href="{{ route('home') }}" class="mt-2 text-sm font-medium text-orange-700 hover:text-orange-800">
                    {{ __('public.donations.return_home') }}
                </a>
            </div>
        @elseif ($donation->isManualPayment())
            <h1 class="text-2xl font-semibold text-black">{{ __('public.donations.outcome_cancelled_title') }}</h1>
            <p class="mt-2 text-black">{{ __('admin.manual_payment.cancelled_notice') }}</p>
        @elseif ($transaction?->status->value === 'cancelled')
            <div class="mx-auto h-12 w-12 rounded-full bg-white border-2 border-gray-300 flex items-center justify-center">
                <svg class="h-6 w-6 text-black" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>

            <h1 class="mt-4 text-2xl font-semibold text-black">{{ __('public.donations.outcome_cancelled_title') }}</h1>
            <p class="mt-2 text-black">{{ __('public.donations.outcome_cancelled_body') }}</p>

            <form method="POST" action="{{ $retryUrl }}" class="mt-6">
                @csrf
                <x-button type="submit" class="max-sm:w-full">{{ __('public.donations.try_again') }}</x-button>
            </form>
        @elseif ($transaction?->status->value === 'failed')
            <div class="mx-auto h-12 w-12 rounded-full bg-red-100 flex items-center justify-center">
                <svg class="h-6 w-6 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </div>

            <h1 class="mt-4 text-2xl font-semibold text-red-700">{{ __('public.donations.outcome_failed_title') }}</h1>
            <p class="mt-2 text-black">{{ __('public.donations.outcome_failed_body') }}</p>

            <form method="POST" action="{{ $retryUrl }}" class="mt-6">
                @csrf
                <x-button type="submit" class="max-sm:w-full">{{ __('public.donations.try_again') }}</x-button>
            </form>
        @else
            <h1 class="mt-4 text-2xl font-semibold text-black">{{ __('public.donations.outcome_pending_title') }}</h1>
            <p class="mt-2 text-black">{{ __('public.donations.outcome_pending_body') }}</p>
            @if($donation->status->value === 'pending')
                <form method="POST" action="{{ $retryUrl }}" class="mt-6">@csrf<x-button type="submit" class="max-sm:w-full">{{ __('Continue payment') }}</x-button></form>
            @endif
        @endif
    </div>
</x-public-layout>

<x-app-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ $donation->donation_number }}</h1>
    </x-slot>

    @php
        $status = $donation->status->value;
        $transactionStatus = $transaction?->status->value;
        $canRetry = in_array($transactionStatus, ['failed', 'cancelled'], true) || in_array($status, ['failed', 'cancelled'], true);
    @endphp

    <div class="py-8 px-4 sm:px-6 lg:px-8 print:p-0">
        <div class="max-w-2xl space-y-6">
            <a href="{{ route('dashboard.donations') }}" class="print:hidden inline-block text-sm font-medium text-black hover:text-orange-700">&larr; {{ __('Back to donation history') }}</a>

            @if (in_array($status, ['paid', 'refunded']))
                @if($status === 'refunded')<x-alert>{{ __('This donation has been refunded.') }}</x-alert>@endif
                @include('donations.partials.receipt', ['donation' => $donation, 'transaction' => $transaction])

                <div class="print:hidden flex flex-wrap items-center gap-3">
                    <x-button type="button" onclick="window.print()">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
                        </svg>
                        {{ __('public.donations.print_receipt') }}
                    </x-button>
                    @if ($donation->donor_email)
                        <span class="text-sm text-black">{{ __('public.donations.email_receipt_note') }}</span>
                    @endif
                </div>
            @else
                <div class="bg-white rounded-xl border border-gray-200 p-6 space-y-4">
                    @if ($canRetry)
                        <x-alert type="error">
                            {{ $transactionStatus === 'cancelled' ? __('public.donations.outcome_cancelled_body') : __('public.donations.outcome_failed_body') }}
                            @if ($transaction?->failure_message)
                                <div class="mt-1">{{ __('Reason') }}: {{ $transaction->failure_message }}</div>
                            @endif
                        </x-alert>
                    @else
                        <x-alert type="info">{{ __('public.donations.outcome_pending_body') }}</x-alert>
                    @endif

                    <dl class="divide-y divide-gray-100 text-sm">
                        <div class="flex justify-between py-2.5"><dt class="text-black">{{ __('public.donations.fund') }}</dt><dd class="font-medium text-black">{{ $donation->donationCategory?->trans('name') ?? '—' }}</dd></div>
                        <div class="flex justify-between py-2.5"><dt class="text-black">{{ __('public.donations.amount') }}</dt><dd class="font-medium text-black">{{ \App\Support\Money::format($donation->amount) }}</dd></div>
                        <div class="flex justify-between py-2.5"><dt class="text-black">{{ __('Date') }}</dt><dd class="font-medium text-black">{{ \App\Support\LocalizedDate::format($donation->created_at) }}</dd></div>
                    </dl>

                    @if ($canRetry || ($status === 'pending' && $transaction?->checkout_url))
                        <form method="POST" action="{{ route('dashboard.donations.retry', $donation) }}">
                            @csrf
                            <x-button type="submit">{{ __('public.donations.try_again') }}</x-button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-app-layout>

{{--
    Official receipt for a paid donation. Shared by the member and admin
    donation pages; it is the only part of the page that gets printed.
    Expects: $donation (with receipt + donationCategory loaded), $transaction (completed, may be null).
--}}
@php
    $receipt = $donation->receipt;
    $rows = [
        __('Receipt no.') => $receipt?->receipt_number ?? '—',
        __('Donation no.') => $donation->donation_number,
        __('Donor') => $donation->donor_name,
        __('Phone number') => $donation->donor_phone ?: '—',
        __('public.donations.fund') => $donation->donationCategory?->trans('name') ?? '—',
        __('Payment method') => $donation->payment_method_label ?? '—',
        __('public.donations.transaction_id') => $transaction?->transaction_id ?? '—',
        __('public.donations.payment_time') => $donation->paid_at ? \App\Support\LocalizedDate::format($donation->paid_at, pattern: $donation->isManualPayment() ? 'j F, Y' : 'j F, Y, g:i A') : '—',
    ];
    if ($donation->isManualPayment() && filled($donation->metadata['note'] ?? null)) { $rows[__('Note')] = $donation->metadata['note']; }
    if ($donation->program_title) { $rows[__('programs.program')] = $donation->program_title; }
@endphp

<div id="receipt" class="bg-white rounded-xl border-2 border-orange-500 p-6 sm:p-8 print:border print:border-gray-400 print:rounded-none">
    <div class="flex items-start justify-between gap-4 border-b border-gray-200 pb-5">
        <div>
            <div class="inline-flex items-center gap-2 text-lg font-bold text-black">
                <svg class="h-6 w-6 text-orange-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" />
                </svg>
                {{ __('nav.app_name') }}
            </div>
            <div class="mt-1 text-sm font-semibold uppercase tracking-wide text-black">{{ __('Donation Receipt') }}</div>
        </div>
        <div class="text-right text-sm text-black">
            <div>{{ __('Issued') }}</div>
            <div class="font-semibold">{{ $receipt?->issued_at ? \App\Support\LocalizedDate::format($receipt->issued_at) : '—' }}</div>
        </div>
    </div>

    <div class="py-6 text-center">
        <div class="text-sm text-black">{{ __('Amount received') }}</div>
        <div class="mt-1 text-3xl font-bold text-orange-700">{{ \App\Support\Money::format($donation->amount) }}</div>
    </div>

    <dl class="divide-y divide-gray-100 text-sm">
        @foreach ($rows as $label => $value)
            <div class="flex justify-between gap-4 py-2.5">
                <dt class="text-black">{{ $label }}</dt>
                <dd class="font-medium text-black text-right break-all">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <p class="mt-6 border-t border-gray-200 pt-5 text-center text-sm text-black">
        {{ __('Thank you for your generous support. May Allah accept it from you.') }}
    </p>
</div>

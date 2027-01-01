<x-app-layout :title="$donation->donation_number" :breadcrumbs="[[__('Donation History'), route('dashboard.donations')], [$donation->donation_number]]">
    @php
        $status = $donation->status->value;
        $transactionStatus = $transaction?->status->value;
        $isManual = $donation->isManualPayment();
        $canRetry = ! $isManual && (in_array($transactionStatus, ['failed', 'cancelled'], true) || in_array($status, ['failed', 'cancelled'], true));
        $hasReceipt = in_array($status, ['paid', 'refunded'], true);
        $details = [
            __('Donation no.') => $donation->donation_number,
            __('public.donations.fund') => $donation->donationCategory?->trans('name'),
            __('public.donations.amount') => \App\Support\Money::format($donation->amount),
            __('Date') => \App\Support\LocalizedDate::format($donation->created_at),
        ];
        if ($donation->program_title) { $details[__('programs.program')] = $donation->program_title; }
    @endphp

    <x-admin.page-header :title="\App\Support\Money::format($donation->amount)" :back="route('dashboard.donations')" :backLabel="__('Back to donation history')">
        <x-slot name="meta">
            <x-admin.status :value="$donation->status" />
            <span>{{ $donation->donation_number }}</span>
            <x-admin.contact-line icon="calendar">{{ \App\Support\LocalizedDate::format($donation->created_at) }}</x-admin.contact-line>
        </x-slot>
        @if ($hasReceipt)
            <x-slot name="actions">
                <x-admin.button icon="printer" onclick="window.print()">{{ __('public.donations.print_receipt') }}</x-admin.button>
            </x-slot>
        @endif
    </x-admin.page-header>

    @if ($hasReceipt)
        @if ($status === 'refunded')<x-admin.alert>{{ __('This donation has been refunded.') }}</x-admin.alert>@endif

        <div class="max-w-2xl space-y-3 print:max-w-none">
            @include('donations.partials.receipt', ['donation' => $donation, 'transaction' => $transaction])
            @if ($donation->donor_email)
                <p class="flex items-start gap-2 text-stone-600 print:hidden"><x-icon name="envelope" class="mt-0.5 h-4 w-4 shrink-0" />{{ __('public.donations.email_receipt_note') }}</p>
            @endif
        </div>
    @else
        @if ($isManual)
            <x-admin.alert type="warning">
                {{ __('admin.manual_payment.cancelled_notice') }}
                @if ($reason = $donation->metadata['cancellation']['reason'] ?? null)
                    <div class="mt-1">{{ __('Reason') }}: {{ $reason }}</div>
                @endif
            </x-admin.alert>
        @elseif ($canRetry)
            <x-admin.alert type="error">
                {{ $transactionStatus === 'cancelled' ? __('public.donations.outcome_cancelled_body') : __('public.donations.outcome_failed_body') }}
                @if ($transaction?->failure_message)
                    <div class="mt-1">{{ __('Reason') }}: {{ $transaction->failure_message }}</div>
                @endif
            </x-admin.alert>
        @else
            <x-admin.alert type="warning">{{ __('member-area.donations.not_paid_yet') }}</x-admin.alert>
        @endif

        <x-admin.card :title="__('admin.donate.details')" icon="heart" class="max-w-2xl">
            <x-admin.details :items="$details" />
            @if ($canRetry || $status === 'pending')
                <x-slot name="footer">
                    <form method="POST" action="{{ route('dashboard.donations.retry', $donation) }}">
                        @csrf
                        <x-admin.button type="submit" icon="refresh">{{ $canRetry ? __('public.donations.try_again') : __('member-area.donations.continue_payment') }}</x-admin.button>
                    </form>
                </x-slot>
            @endif
        </x-admin.card>
    @endif
</x-app-layout>

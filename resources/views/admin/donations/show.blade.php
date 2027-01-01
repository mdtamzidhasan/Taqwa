<x-admin-layout :title="$donation->donation_number" :breadcrumbs="[[__('Donation History'), route('admin.donations.index')], [$donation->donation_number]]">
    @php
        $completed = $transactions->first(fn ($tx) => $tx->status->value === 'completed');
        $dateTime = fn ($value) => $value ? \App\Support\LocalizedDate::format($value, pattern: 'j F, Y, g:i A') : '—';
        $isPaid = $donation->status->value === 'paid';

        $details = [
            __('Donation no.') => $donation->donation_number,
            __('public.donations.fund') => $donation->donationCategory?->trans('name') ?? '—',
            __('public.donations.amount') => \App\Support\Money::format($donation->amount),
            __('Source') => match ($donation->source) {
                \App\Enums\DonationSource::Member => __('Member (logged in)'),
                \App\Enums\DonationSource::Admin => __('admin.manual_payment.source'),
                default => __('Public website'),
            },
            __('Created') => $dateTime($donation->created_at),
            __('public.donations.payment_time') => $donation->isManualPayment() && $donation->paid_at ? \App\Support\LocalizedDate::format($donation->paid_at) : $dateTime($donation->paid_at),
            __('Payment method') => $donation->payment_method_label ?? '—',
            __('Anonymous') => $donation->is_anonymous ? __('Yes') : __('No'),
        ];

        if ($donation->isManualPayment()) {
            $details[__('admin.manual_payment.recorded_by')] = $donation->receipt?->generatedBy?->name ?? '—';
            $details[__('Note')] = $donation->metadata['note'] ?? '—';
            if ($cancellation = $donation->metadata['cancellation'] ?? null) {
                $details[__('admin.manual_payment.cancel_reason')] = $cancellation['reason'];
                $details[__('admin.manual_payment.cancelled_by')] = $cancellation['cancelled_by'];
                $details[__('admin.manual_payment.cancelled_at')] = $dateTime(\Carbon\Carbon::parse($cancellation['cancelled_at']));
            }
        }

        if ($donation->program_title) { $details[__('programs.program')] = $donation->program_title; }

        $donor = [
            __('Name') => $donation->donor_name,
            __('Phone number') => $donation->donor_phone ?: '—',
            __('Email') => $donation->donor_email ?: '—',
            __('Address') => $donation->donor_address ?: '—',
            __('Message') => $donation->donor_message ?: '—',
        ];

        $previous = url()->previous();
        $back = $previous !== url()->current() && str_contains($previous, route('admin.donations.index')) ? $previous : route('admin.donations.index');
    @endphp

    <x-admin.page-header :title="\App\Support\Money::format($donation->amount)" :back="$back" :backLabel="__('Back to donation history')">
        <x-slot name="meta">
            <x-admin.status :value="$donation->status" />
            <span>{{ __('Donation') }} {{ $donation->donation_number }}</span>
        </x-slot>
        @if ($isPaid)
            <x-slot name="actions">
                @if ($donation->isManualPayment())
                    @can('payment.record')
                        <x-admin.button variant="danger-outline" icon="ban" x-data @click="$dispatch('open-modal', 'cancel-payment')">{{ __('admin.manual_payment.cancel') }}</x-admin.button>
                    @endcan
                @endif
                <x-admin.button icon="printer" onclick="window.print()">{{ __('public.donations.print_receipt') }}</x-admin.button>
            </x-slot>
        @endif
    </x-admin.page-header>

    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-5">
        {{-- Details (screen only) --}}
        <div class="min-w-0 space-y-6 print:hidden xl:col-span-3">
            <x-admin.card :title="__('Donation details')" icon="donations">
                <x-admin.details :items="$details" />
            </x-admin.card>

            <x-admin.card :title="__('Donor')" icon="user">
                <x-slot name="actions">
                    @if ($donation->user)
                        @can('view', $donation->user)
                            <a href="{{ route('admin.users.show', $donation->user) }}" class="inline-flex items-center gap-1 rounded text-sm font-semibold text-orange-700 hover:text-orange-800 hover:underline">{{ __('View member profile') }}<x-icon name="arrow-right" class="h-4 w-4" /></a>
                        @endcan
                    @else
                        <x-admin.badge icon="user">{{ __('Guest donor') }}</x-admin.badge>
                    @endif
                </x-slot>
                <x-admin.details :items="$donor" />
            </x-admin.card>

            <x-admin.card :title="__('Payment attempts')" icon="credit-card" flush>
                @if ($transactions->isEmpty())
                    <x-admin.empty-state compact icon="credit-card" :title="__('No payment has been attempted for this donation.')" />
                @else
                    <x-admin.table :caption="__('Payment attempts')">
                        <x-slot name="head">
                            <x-admin.th>{{ __('Invoice no.') }}</x-admin.th>
                            <x-admin.th>{{ __('public.donations.transaction_id') }}</x-admin.th>
                            <x-admin.th>{{ __('Status') }}</x-admin.th>
                            <x-admin.th>{{ __('Time') }}</x-admin.th>
                        </x-slot>
                        @foreach ($transactions as $tx)
                            <tr role="row">
                                <x-admin.td primary>
                                    <div>
                                        <div class="break-all font-semibold">{{ $tx->merchant_invoice_number }}</div>
                                        <div class="text-xs text-stone-600">{{ $tx->gateway === \App\Enums\PaymentGateway::Manual ? __('admin.manual_payment.source') : ucfirst($tx->gateway->value) }}</div>
                                    </div>
                                </x-admin.td>
                                <x-admin.td :label="__('public.donations.transaction_id')" class="break-all">{{ $tx->transaction_id ?? '—' }}</x-admin.td>
                                <x-admin.td :label="__('Status')">
                                    <div>
                                        <x-admin.status :value="$tx->status" />
                                        @if ($tx->failure_message)
                                            <div class="mt-1 text-xs text-red-700">{{ $tx->failure_message }}</div>
                                        @endif
                                    </div>
                                </x-admin.td>
                                <x-admin.td :label="__('Time')" class="text-stone-600">{{ $dateTime($tx->completed_at ?? $tx->initiated_at) }}</x-admin.td>
                            </tr>
                        @endforeach
                    </x-admin.table>
                @endif
            </x-admin.card>
        </div>

        {{-- Receipt (the only part that is printed) --}}
        <div class="min-w-0 xl:col-span-2">
            @if ($isPaid)
                @include('donations.partials.receipt', ['donation' => $donation, 'transaction' => $completed])
            @else
                <x-admin.card :title="__('admin.donations.receipt')" icon="document" class="print:hidden" flush>
                    <x-admin.empty-state compact icon="document" :title="$donation->isManualPayment() ? __('admin.manual_payment.cancelled_notice') : __('A receipt is issued once the payment is completed.')" />
                </x-admin.card>
            @endif
        </div>
    </div>

    @if ($isPaid && $donation->isManualPayment())
        @can('payment.record')
            <x-admin.modal name="cancel-payment" icon="ban" :title="__('admin.manual_payment.cancel_title')" :description="__('admin.manual_payment.cancel_description')" :show="$errors->has('cancellation_reason')">
                <form method="POST" action="{{ route('admin.manual-payments.cancel', $donation) }}" class="mt-4">
                    @csrf
                    <x-admin.textarea name="cancellation_reason" rows="3" maxlength="500" :label="__('admin.manual_payment.cancel_reason')" :value="old('cancellation_reason')" required />
                    <div class="mt-5 flex flex-wrap justify-end gap-2">
                        <x-admin.button variant="secondary" @click="$dispatch('close-modal', 'cancel-payment')">{{ __('admin.manual_payment.keep') }}</x-admin.button>
                        <x-admin.button type="submit" variant="danger">{{ __('admin.manual_payment.cancel') }}</x-admin.button>
                    </div>
                </form>
            </x-admin.modal>
        @endcan
    @endif
</x-admin-layout>

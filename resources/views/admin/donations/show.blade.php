<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('Donation') }} {{ $donation->donation_number }}</h1>
    </x-slot>

    @php
        $statusColors = ['paid' => 'green', 'pending' => 'yellow', 'failed' => 'red', 'cancelled' => 'gray', 'refunded' => 'gray'];
        $txColors = ['completed' => 'green', 'pending' => 'yellow', 'initiated' => 'yellow', 'failed' => 'red', 'cancelled' => 'gray'];
        $completed = $transactions->first(fn ($tx) => $tx->status->value === 'completed');
        $dateTime = fn ($value) => $value ? \App\Support\LocalizedDate::format($value, pattern: 'j F, Y, g:i A') : '—';

        $details = [
            __('Donation no.') => $donation->donation_number,
            __('public.donations.fund') => $donation->donationCategory?->trans('name') ?? '—',
            __('public.donations.amount') => \App\Support\Money::format($donation->amount),
            __('Source') => $donation->source === \App\Enums\DonationSource::Member ? __('Member (logged in)') : __('Public website'),
            __('Created') => $dateTime($donation->created_at),
            __('public.donations.payment_time') => $dateTime($donation->paid_at),
            __('Payment method') => $donation->payment_method ? ucfirst($donation->payment_method) : '—',
            __('Anonymous') => $donation->is_anonymous ? __('Yes') : __('No'),
        ];

        if ($donation->program_title) { $details[__('programs.program')] = $donation->program_title; }

        $donor = [
            __('Name') => $donation->donor_name,
            __('Phone number') => $donation->donor_phone ?: '—',
            __('Email') => $donation->donor_email ?: '—',
            __('Address') => $donation->donor_address ?: '—',
            __('Message') => $donation->donor_message ?: '—',
        ];
    @endphp

    <div class="print:hidden mb-4">
        <a href="{{ url()->previous() !== url()->current() && str_contains(url()->previous(), route('admin.donations.index')) ? url()->previous() : route('admin.donations.index') }}"
           class="text-sm font-medium text-black hover:text-orange-700">&larr; {{ __('Back to donation history') }}</a>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-5 gap-6 items-start">
        {{-- Details (screen only) --}}
        <div class="print:hidden xl:col-span-3 space-y-6">
            <div class="bg-white rounded-xl border border-gray-200">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between gap-4">
                    <h2 class="text-base font-bold text-black">{{ __('Donation details') }}</h2>
                    <x-badge :color="$statusColors[$donation->status->value] ?? 'gray'">{{ __(ucfirst($donation->status->value)) }}</x-badge>
                </div>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-5 p-6 text-sm">
                    @foreach ($details as $label => $value)
                        <div>
                            <dt class="font-semibold text-black">{{ $label }}</dt>
                            <dd class="mt-1 text-black break-words">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <div class="bg-white rounded-xl border border-gray-200">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between gap-4">
                    <h2 class="text-base font-bold text-black">{{ __('Donor') }}</h2>
                    @if ($donation->user)
                        @can('view', $donation->user)
                            <a href="{{ route('admin.users.show', $donation->user) }}" class="text-sm font-medium text-orange-700 hover:text-orange-800">{{ __('View member profile') }} &rarr;</a>
                        @endcan
                    @else
                        <span class="text-sm text-black">{{ __('Guest donor') }}</span>
                    @endif
                </div>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-5 p-6 text-sm">
                    @foreach ($donor as $label => $value)
                        <div>
                            <dt class="font-semibold text-black">{{ $label }}</dt>
                            <dd class="mt-1 text-black break-words whitespace-pre-line">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

            <div class="bg-white rounded-xl border border-gray-200">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h2 class="text-base font-bold text-black">{{ __('Payment attempts') }}</h2>
                </div>
                @if ($transactions->isEmpty())
                    <p class="p-6 text-sm text-black">{{ __('No payment has been attempted for this donation.') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="data-table min-w-full divide-y divide-gray-200 text-sm">
                            <thead>
                                <tr>
                                    <th class="px-6 py-3 text-left font-semibold text-black">{{ __('Invoice no.') }}</th>
                                    <th class="px-6 py-3 text-left font-semibold text-black">{{ __('public.donations.transaction_id') }}</th>
                                    <th class="px-6 py-3 text-left font-semibold text-black">{{ __('Status') }}</th>
                                    <th class="px-6 py-3 text-left font-semibold text-black">{{ __('Time') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach ($transactions as $tx)
                                    <tr>
                                        <td class="px-6 py-3 text-black whitespace-nowrap">
                                            {{ $tx->merchant_invoice_number }}
                                            <div class="text-xs">{{ ucfirst($tx->gateway->value) }}</div>
                                        </td>
                                        <td class="px-6 py-3 text-black whitespace-nowrap">{{ $tx->transaction_id ?? '—' }}</td>
                                        <td class="px-6 py-3">
                                            <x-badge :color="$txColors[$tx->status->value] ?? 'gray'">{{ __(ucfirst($tx->status->value)) }}</x-badge>
                                            @if ($tx->failure_message)
                                                <div class="mt-1 text-xs text-red-700">{{ $tx->failure_message }}</div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-3 text-black whitespace-nowrap">{{ $dateTime($tx->completed_at ?? $tx->initiated_at) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- Receipt (the only part that is printed) --}}
        <div class="xl:col-span-2 space-y-4">
            @if ($donation->status->value === 'paid')
                @include('donations.partials.receipt', ['donation' => $donation, 'transaction' => $completed])

                <div class="print:hidden">
                    <x-button type="button" onclick="window.print()">{{ __('public.donations.print_receipt') }}</x-button>
                </div>
            @else
                <div class="print:hidden bg-white rounded-xl border border-dashed border-gray-300 p-6 text-sm text-black">
                    {{ __('A receipt is issued once the payment is completed.') }}
                </div>
            @endif
        </div>
    </div>
</x-admin-layout>

{{--
    Donation table for the admin panel and the member area.
    Expects $donations; optional $showDonor (default true) and $detailRoute.
--}}
@php
    $showDonor = $showDonor ?? true;
    $detailRoute = $detailRoute ?? 'admin.donations.show';
@endphp

<x-admin.table :caption="__('admin.donations.list')">
    <x-slot name="head">
        <x-admin.th>{{ __('Donation no.') }}</x-admin.th>
        @if ($showDonor)<x-admin.th>{{ __('Donor') }}</x-admin.th>@endif
        <x-admin.th>{{ __('public.donations.fund') }}</x-admin.th>
        <x-admin.th align="right">{{ __('public.donations.amount') }}</x-admin.th>
        <x-admin.th>{{ __('Status') }}</x-admin.th>
        <x-admin.th>{{ __('Date') }}</x-admin.th>
        <x-admin.th align="right"><span class="sr-only">{{ __('admin.actions') }}</span></x-admin.th>
    </x-slot>

    @foreach ($donations as $donation)
        <tr role="row">
            <x-admin.td primary class="font-semibold xl:whitespace-nowrap">{{ $donation->donation_number }}</x-admin.td>
            @if ($showDonor)
                <x-admin.td :label="__('Donor')">
                    <div>
                        <div class="font-medium">{{ $donation->user?->name ?? $donation->donor_name }}</div>
                        <div class="text-xs text-stone-600">
                            {{ $donation->donor_phone }}
                            @if ($donation->user)
                                &middot; <a href="{{ route('admin.users.show', $donation->user) }}" class="rounded text-orange-700 underline hover:text-orange-800">{{ __('Member') }}</a>
                            @else
                                &middot; {{ __('Guest') }}
                            @endif
                            @if ($donation->is_anonymous)
                                &middot; {{ __('Anonymous') }}
                            @endif
                        </div>
                    </div>
                </x-admin.td>
            @endif
            <x-admin.td :label="__('public.donations.fund')">
                <div>
                    {{ $donation->donationCategory?->trans('name') ?? '—' }}
                    @if ($donation->program_title)<div class="text-xs text-stone-600">{{ $donation->program_title }}</div>@endif
                    @if ($donation->isManualPayment())
                        <div class="text-xs text-stone-600">{{ __('admin.manual_payment.source') }} &middot; {{ $donation->payment_method_label }}@if ($donation->paid_at) &middot; {{ \App\Support\LocalizedDate::format($donation->paid_at, pattern: 'j M Y') }}@endif</div>
                    @endif
                </div>
            </x-admin.td>
            <x-admin.td :label="__('public.donations.amount')" align="right" class="whitespace-nowrap font-semibold">৳{{ number_format((float) $donation->amount) }}</x-admin.td>
            <x-admin.td :label="__('Status')"><x-admin.status :value="$donation->status" /></x-admin.td>
            <x-admin.td :label="__('Date')" class="text-stone-600">{{ \App\Support\LocalizedDate::format($donation->created_at, pattern: 'j M Y') }}</x-admin.td>
            <x-admin.td actions>
                @php $paid = $donation->status->value === 'paid'; @endphp
                <x-admin.row-actions>
                    <x-admin.button variant="secondary" size="sm" :icon="$paid ? 'document' : 'eye'" :href="route($detailRoute, $donation)">{{ $paid ? __('Receipt') : __('Details') }}<span class="sr-only">{{ $donation->donation_number }}</span></x-admin.button>
                </x-admin.row-actions>
            </x-admin.td>
        </tr>
    @endforeach
</x-admin.table>

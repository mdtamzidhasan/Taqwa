{{--
    Donation table shared by the member history, the admin history and the
    "last donation" box on the donate page.
    Expects: $donations (iterable), optional $showDonor (bool),
    optional $detailRoute (route name of the details/receipt page; defaults to the member one).
--}}
@php
    $showDonor = $showDonor ?? false;
    $detailRoute = $detailRoute ?? 'dashboard.donations.show';
    $statusColors = ['paid' => 'green', 'pending' => 'yellow', 'failed' => 'red', 'cancelled' => 'gray', 'refunded' => 'gray'];
@endphp

<div class="overflow-x-auto">
    <table class="data-table min-w-full divide-y divide-gray-200 text-sm">
        <thead>
            <tr>
                <th class="px-6 py-3 text-left font-semibold text-black whitespace-nowrap">{{ __('Donation no.') }}</th>
                @if ($showDonor)
                    <th class="px-6 py-3 text-left font-semibold text-black">{{ __('Donor') }}</th>
                @endif
                <th class="px-6 py-3 text-left font-semibold text-black">{{ __('public.donations.fund') }}</th>
                <th class="px-6 py-3 text-right font-semibold text-black">{{ __('public.donations.amount') }}</th>
                <th class="px-6 py-3 text-left font-semibold text-black">{{ __('Status') }}</th>
                <th class="px-6 py-3 text-left font-semibold text-black">{{ __('Date') }}</th>
                <th class="px-6 py-3"><span class="sr-only">{{ __('Details') }}</span></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @foreach ($donations as $donation)
                <tr>
                    <td class="px-6 py-3 text-black whitespace-nowrap">{{ $donation->donation_number }}</td>
                    @if ($showDonor)
                        <td class="px-6 py-3 text-black">
                            <div class="font-medium">{{ $donation->user?->name ?? $donation->donor_name }}</div>
                            <div class="text-xs">
                                {{ $donation->donor_phone }}
                                @if ($donation->user)
                                    &middot; <a href="{{ route('admin.users.show', $donation->user) }}" class="text-orange-700 hover:text-orange-800">{{ __('Member') }}</a>
                                @else
                                    &middot; {{ __('Guest') }}
                                @endif
                                @if ($donation->is_anonymous)
                                    &middot; {{ __('Anonymous') }}
                                @endif
                            </div>
                        </td>
                    @endif
                    <td class="px-6 py-3 text-black">{{ $donation->donationCategory?->trans('name') ?? '—' }}@if($donation->program_title)<div class="mt-1 text-xs text-gray-600">{{ $donation->program_title }}</div>@endif</td>
                    <td class="px-6 py-3 text-black text-right whitespace-nowrap font-medium">৳{{ number_format((float) $donation->amount) }}</td>
                    <td class="px-6 py-3">
                        <x-badge :color="$statusColors[$donation->status->value] ?? 'gray'">{{ __(ucfirst($donation->status->value)) }}</x-badge>
                    </td>
                    <td class="px-6 py-3 text-black whitespace-nowrap">{{ \App\Support\LocalizedDate::format($donation->created_at) }}</td>
                    <td class="px-6 py-3 text-right whitespace-nowrap">
                        <a href="{{ route($detailRoute, $donation) }}" class="font-medium text-orange-700 hover:text-orange-800">{{ $donation->status->value === 'paid' ? __('Receipt') : __('Details') }}</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

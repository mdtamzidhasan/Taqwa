{{-- Donate page of the member area and the admin panel; the controller picks the layout. --}}
<x-dynamic-component :component="$layout" :title="__('nav.donate')" :breadcrumbs="[[__('nav.donate')]]">
    @php
        $isAdmin = $layout === 'admin-layout';
        $canViewAll = $isAdmin && $user->can('donation.view');
        $historyUrl = match (true) {
            $canViewAll => route('admin.donations.index', ['name' => $user->name]),
            $isAdmin => null,
            default => route('dashboard.donations'),
        };
        $selectedMonth = old('donation_month', request()->query('month', now()->format('Y-m')));
        if (! isset($months[$selectedMonth])) { $selectedMonth = $months->keys()->first(); }
        $monthLabels = collect($months)->map(fn ($month) => $month->translatedFormat('F Y'));
    @endphp

    <x-admin.page-header :title="__('nav.donate')" :description="__('admin.donate.description')" />

    @if ($submitted = session('donation'))
        <x-admin.alert :type="$submitted['status'] === 'paid' ? 'success' : ($submitted['status'] === 'failed' ? 'error' : 'info')">
            @if ($submitted['status'] === 'paid')
                {{ __('Thank you! Your donation :number was received.', ['number' => $submitted['number']]) }}
            @elseif ($submitted['status'] === 'failed')
                {{ __('Payment for donation :number failed.', ['number' => $submitted['number']]) }}
            @else
                {{ __('Your donation :number has been recorded and is awaiting payment.', ['number' => $submitted['number']]) }}
            @endif
            <a href="{{ $submitted['receipt_url'] }}" class="ms-1 font-semibold text-orange-800 underline">{{ __('View receipt') }}</a>
        </x-admin.alert>
    @endif

    {{-- Donor details come from the account, so they are shown, not asked for --}}
    <x-admin.card>
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-center gap-3">
                <x-admin.avatar :name="$user->name" />
                <div class="min-w-0">
                    <div class="font-semibold">{{ __('Donating as') }} {{ $user->name }}</div>
                    <div class="mt-0.5 hidden flex-wrap gap-x-4 gap-y-1 sm:flex">
                        @if ($user->phone)<x-admin.contact-line icon="phone">{{ $user->phone }}</x-admin.contact-line>@endif
                        @if ($user->email)<x-admin.contact-line icon="envelope">{{ $user->email }}</x-admin.contact-line>@endif
                    </div>
                </div>
            </div>
            <a href="{{ route('profile.edit') }}" class="inline-flex items-center gap-1.5 rounded text-sm font-semibold text-orange-700 max-md:min-h-[40px] hover:text-orange-800 hover:underline"><x-icon name="edit" class="h-4 w-4" />{{ __('Not correct? Update profile') }}</a>
        </div>
    </x-admin.card>

    @if ($categories->isEmpty())
        <x-admin.card flush>
            <x-admin.empty-state icon="heart" :title="__('public.donations.unavailable_title')" :description="__('public.donations.unavailable_description')" />
        </x-admin.card>
    @else
        <form
            method="POST"
            action="{{ route($storeRoute) }}"
            class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3"
            x-data="{
                categoryId: '{{ old('donation_category_id', $categories->first()?->id) }}',
                amount: '{{ old('amount') }}',
                month: @js($selectedMonth),
                funds: @js($categories->mapWithKeys(fn ($category) => [$category->id => $category->trans('name')])),
                monthLabels: @js($monthLabels),
                suggestedAmounts: @js($suggestedAmounts),
            }"
        >
            @csrf

            <x-admin.card :title="__('admin.donate.details')" icon="heart" class="lg:col-span-2">
                <div class="space-y-5">
                    <div class="grid gap-5 sm:grid-cols-2">
                        <x-admin.select name="donation_category_id" :label="__('public.donations.fund')" x-model="categoryId" required>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('donation_category_id') == $category->id)>{{ $category->trans('name') }}</option>
                            @endforeach
                        </x-admin.select>

                        @if ($months->isNotEmpty())<x-admin.select name="donation_month" :label="__('Donation for month')" x-on:change="month = $event.target.value" required>
                            @foreach ($months as $key => $month)
                                <option value="{{ $key }}" @selected($selectedMonth === $key)>{{ $monthLabels[$key] }}@if (in_array($key, $paidMonths, true)) — {{ __('Already paid') }}@endif</option>
                            @endforeach
                        </x-admin.select>@endif
                    </div>

                    <div>
                        <x-admin.input name="amount" type="number" inputmode="numeric" prefix="৳" min="1" step="1" x-model="amount" required
                                       :label="__('public.donations.amount')" :placeholder="__('public.donations.amount_placeholder')" :hint="__('admin.donate.amount_hint')" />
                        <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4" role="group" aria-label="{{ __('admin.donate.suggested') }}">
                            <template x-for="suggestedAmount in suggestedAmounts" :key="suggestedAmount">
                                <button
                                    type="button"
                                    @click="amount = String(suggestedAmount)"
                                    :aria-pressed="(String(amount) === String(suggestedAmount)).toString()"
                                    :class="String(amount) === String(suggestedAmount) ? 'border-orange-700 bg-orange-50 text-orange-800 ring-1 ring-orange-700' : 'border-stone-300 bg-white text-stone-900 hover:border-stone-500'"
                                    class="flex min-h-[44px] items-center justify-center gap-1.5 rounded border px-3 text-sm font-semibold tabular-nums"
                                >
                                    <x-icon name="check" class="h-4 w-4" x-show="String(amount) === String(suggestedAmount)" />
                                    <span x-text="'৳' + Number(suggestedAmount).toLocaleString('en-US')"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <x-admin.textarea name="donor_message" rows="3" :label="__('public.donations.message_optional')" :placeholder="__('public.donations.message_placeholder')" :value="old('donor_message')" />

                    <x-admin.checkbox name="is_anonymous" :label="__('public.donations.anonymous_label')" :checked="(bool) old('is_anonymous')" />
                </div>
            </x-admin.card>

            <x-admin.card :title="__('admin.donate.summary')" icon="document" class="lg:sticky lg:top-24">
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-stone-600">{{ __('public.donations.fund') }}</dt><dd class="text-right font-medium" x-text="funds[categoryId]"></dd></div>
                    @if ($months->isNotEmpty())<div class="flex justify-between gap-4"><dt class="text-stone-600">{{ __('admin.donate.month') }}</dt><dd class="text-right font-medium" x-text="monthLabels[month]"></dd></div>@endif
                    <div class="border-t border-stone-200 pt-3">
                        <dt class="text-stone-600">{{ __('public.donations.amount') }}</dt>
                        <dd class="mt-0.5" aria-live="polite">
                            <span class="break-all text-2xl font-bold tabular-nums" x-show="Number(amount) > 0" x-cloak x-text="'৳' + Number(amount).toLocaleString('en-US')"></span>
                            <span class="font-medium text-stone-600" x-show="! (Number(amount) > 0)">{{ __('admin.donate.no_amount') }}</span>
                        </dd>
                    </div>
                </dl>
                <x-admin.button type="submit" icon="heart" class="mt-5 w-full">{{ __('nav.donate') }}</x-admin.button>
            </x-admin.card>
        </form>
    @endif

    {{-- Only the most recent donation; the full list is on the Donation History page --}}
    <x-admin.card :title="__('Last donation')" icon="history" flush>
        @if ($historyUrl && $lastDonation)
            <x-slot name="actions">
                <a href="{{ $historyUrl }}" class="inline-flex items-center gap-1 rounded text-sm font-semibold text-orange-700 hover:text-orange-800 hover:underline">{{ __('View full history') }}<x-icon name="arrow-right" class="h-4 w-4" /></a>
            </x-slot>
        @endif

        @if ($lastDonation)
            @include('admin.donations._table', ['donations' => [$lastDonation], 'showDonor' => false, 'detailRoute' => $canViewAll ? 'admin.donations.show' : 'dashboard.donations.show'])
        @else
            <x-admin.empty-state compact icon="heart" :title="__('You have not made any donations yet.')" />
        @endif
    </x-admin.card>

    <x-admin.card :title="__('admin.donate.payment')" icon="credit-card">
        <x-payment-methods />
    </x-admin.card>
</x-dynamic-component>

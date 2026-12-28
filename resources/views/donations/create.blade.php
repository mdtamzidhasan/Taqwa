<x-dynamic-component :component="$layout">
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('nav.donate') }}</h1>
    </x-slot>

    <div class="{{ $layout === 'app-layout' ? 'py-8 px-4 sm:px-6 lg:px-8' : '' }}">
        <div class="max-w-3xl space-y-6">
            @if ($submitted = session('donation'))
                <x-alert :type="$submitted['status'] === 'paid' ? 'success' : ($submitted['status'] === 'failed' ? 'error' : 'info')">
                    @if ($submitted['status'] === 'paid')
                        {{ __('Thank you! Your donation :number was received.', ['number' => $submitted['number']]) }}
                    @elseif ($submitted['status'] === 'failed')
                        {{ __('Payment for donation :number failed.', ['number' => $submitted['number']]) }}
                    @else
                        {{ __('Your donation :number has been recorded and is awaiting payment.', ['number' => $submitted['number']]) }}
                    @endif
                    <a href="{{ $submitted['receipt_url'] }}" class="ms-1 font-semibold text-orange-700 hover:text-orange-800 underline">{{ __('View receipt') }}</a>
                </x-alert>
            @endif

            @if ($errors->any())
                <x-alert type="error">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            {{-- Donor details come from the account, so they are shown, not asked for --}}
            <div class="bg-white rounded-xl border border-gray-200 p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="h-10 w-10 shrink-0 rounded-full bg-orange-700 text-white flex items-center justify-center font-bold" aria-hidden="true">
                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                    </div>
                    <div class="min-w-0 text-sm text-black">
                        <div class="font-semibold">{{ __('Donating as') }} {{ $user->name }}</div>
                        <div class="truncate">{{ $user->phone }}@if ($user->email) &middot; {{ $user->email }}@endif</div>
                    </div>
                </div>
                <a href="{{ route('profile.edit') }}" class="text-sm font-medium text-black hover:text-orange-700 shrink-0">{{ __('Not correct? Update profile') }}</a>
            </div>

            @if ($categories->isEmpty())
                <x-empty-state
                    :title="__('public.donations.unavailable_title')"
                    :description="__('public.donations.unavailable_description')"
                />
            @else
                <form
                    method="POST"
                    action="{{ route($storeRoute) }}"
                    class="bg-white rounded-xl border border-gray-200 p-6 space-y-6"
                    x-data="{
                        categoryId: '{{ old('donation_category_id', $categories->first()?->id) }}',
                        amount: '{{ old('amount') }}',
                        suggested: @js($suggestedAmountsByCategory),
                        defaults: @js($defaultSuggestedAmounts),
                        get currentSuggestions() { return this.suggested[this.categoryId] ?? this.defaults },
                    }"
                >
                    @csrf

                    <div>
                        <x-input-label for="donation_category_id" :value="__('public.donations.fund')" />
                        <x-select id="donation_category_id" name="donation_category_id" class="mt-1 block w-full" x-model="categoryId" required>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected(old('donation_category_id') == $category->id)>
                                    {{ $category->trans('name') }}
                                </option>
                            @endforeach
                        </x-select>
                        <x-input-error :messages="$errors->get('donation_category_id')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="donation_month" :value="__('Donation for month')" />
                        <x-select id="donation_month" name="donation_month" class="mt-1 block w-full" required>
                            @foreach ($months as $key => $month)
                                @php $isPaid = in_array($key, $paidMonths, true); @endphp
                                <option value="{{ $key }}" @selected(old('donation_month', request()->query('month', now()->format('Y-m'))) === $key)>
                                    {{ $month->translatedFormat('F Y') }}@if ($isPaid) — {{ __('Already paid') }}@endif
                                </option>
                            @endforeach
                        </x-select>
                        <x-input-error :messages="$errors->get('donation_month')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="amount" :value="__('public.donations.amount')" />

                        <div class="mt-2 flex flex-wrap gap-2">
                            <template x-for="suggestedAmount in currentSuggestions" :key="suggestedAmount">
                                <button
                                    type="button"
                                    @click="amount = String(suggestedAmount)"
                                    :class="amount === String(suggestedAmount) ? 'bg-orange-700 text-white border border-orange-700' : 'bg-white text-black border border-gray-300 hover:border-orange-500 hover:text-orange-700'"
                                    class="px-3 py-1.5 rounded-full text-sm"
                                    x-text="'৳' + Number(suggestedAmount).toLocaleString('en-US')"
                                ></button>
                            </template>
                        </div>

                        <div class="relative mt-2">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-black">৳</span>
                            <x-text-input id="amount" type="number" placeholder="{{ __('public.donations.amount_placeholder') }}" name="amount" min="1" step="1" class="block w-full pl-7" x-model="amount" required />
                        </div>
                        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="donor_message" :value="__('public.donations.message_optional')" />
                        <x-textarea id="donor_message" name="donor_message" placeholder="{{ __('public.donations.message_placeholder') }}" class="mt-1 block w-full" rows="3">{{ old('donor_message') }}</x-textarea>
                        <x-input-error :messages="$errors->get('donor_message')" class="mt-2" />
                    </div>

                    <div class="flex items-start gap-2">
                        <input id="is_anonymous" type="checkbox" name="is_anonymous" value="1" class="mt-1 rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500" @checked(old('is_anonymous'))>
                        <label for="is_anonymous" class="text-sm text-black">{{ __('public.donations.anonymous_label') }}</label>
                    </div>

                    <x-button type="submit">{{ __('nav.donate') }}</x-button>
                </form>
            @endif

            {{-- Only the most recent donation; the full list is on the Donation History page --}}
            @php
                $historyUrl = $layout === 'app-layout'
                    ? route('dashboard.donations')
                    : (auth()->user()->can('donation.view') ? route('admin.donations.index', ['name' => $user->name]) : null);
                $useAdminPages = $layout !== 'app-layout' && auth()->user()->can('donation.view');
            @endphp
            <div class="bg-white rounded-xl border border-gray-200">
                <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between gap-4">
                    <h2 class="text-base font-bold text-black">{{ __('Last donation') }}</h2>
                    @if ($historyUrl && $lastDonation)
                        <a href="{{ $historyUrl }}" class="text-sm font-medium text-orange-700 hover:text-orange-800">{{ __('View full history') }} &rarr;</a>
                    @endif
                </div>

                @if ($lastDonation)
                    @include('donations.partials.table', ['donations' => [$lastDonation], 'detailRoute' => $useAdminPages ? 'admin.donations.show' : 'dashboard.donations.show'])
                @else
                    <p class="p-6 text-sm text-black">{{ __('You have not made any donations yet.') }}</p>
                @endif
            </div>
        </div>
    </div>
<x-payment-methods />
</x-dynamic-component>

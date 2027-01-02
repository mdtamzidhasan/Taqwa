<x-public-layout
    :title="__('nav.donate')"
    :description="__('public.donations.description')"
>
    <x-public-heading width="max-w-2xl" :title="__('nav.donate')" :lead="__('public.donations.intro')" />
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-10 lg:pb-16">
        @if ($errors->any())
            <x-alert type="error" class="mb-6">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        @if ($categories->isEmpty())
            <x-empty-state
                :title="__('public.donations.unavailable_title')"
                :description="__('public.donations.unavailable_description')"
                class="mt-8"
            />
        @else
            <form
                method="POST"
                action="{{ route('donations.store') }}"
                class="-mt-5 space-y-6"
                x-data="{
                    categoryId: '{{ old('donation_category_id', $selectedCategoryId ?? $categories->first()?->id) }}',
                    amount: '{{ old('amount', $selectedAmount) }}',
                    suggested: @js($suggestedAmountsByCategory),
                    defaults: @js($defaultSuggestedAmounts),
                    get currentSuggestions() { return this.suggested[this.categoryId] ?? this.defaults },
                }"
            >
                @csrf

                <div class="absolute -left-[9999px]" aria-hidden="true">
                    <label for="{{ $honeypotField }}">Website</label>
                    <input type="text" id="{{ $honeypotField }}" name="{{ $honeypotField }}" tabindex="-1" autocomplete="off">
                </div>
                <input type="hidden" name="{{ $timestampField }}" value="{{ $renderedAtToken }}">

                <div>
                    <x-input-label for="donation_category_id" :value="__('public.donations.fund')" />
                    <x-select id="donation_category_id" name="donation_category_id" class="mt-1 block w-full" x-model="categoryId" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('donation_category_id', $selectedCategoryId) == $category->id)>
                                {{ $category->trans('name') }}
                            </option>
                        @endforeach
                    </x-select>
                    <x-input-error :messages="$errors->get('donation_category_id')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="amount" :value="__('public.donations.amount')" />

                    <div class="mt-2 grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                        <template x-for="suggestedAmount in currentSuggestions" :key="suggestedAmount">
                            <button
                                type="button"
                                @click="amount = String(suggestedAmount)"
                                :class="amount === String(suggestedAmount) ? 'bg-orange-700 text-white border border-orange-700' : 'bg-white text-black border border-gray-300 hover:border-orange-500 hover:text-orange-700'"
                                class="min-h-[48px] rounded-lg px-3 text-base font-semibold sm:min-h-0 sm:rounded-full sm:py-1.5 sm:text-sm sm:font-normal"
                                x-text="'৳' + Number(suggestedAmount).toLocaleString('en-US')"
                            ></button>
                        </template>
                        <button
                            type="button"
                            @click="$refs.amountInput.focus()"
                            :class="! currentSuggestions.map(String).includes(amount) && amount !== '' ? 'bg-orange-700 text-white border border-orange-700' : 'bg-white text-black border border-gray-300 hover:border-orange-500 hover:text-orange-700'"
                            class="col-span-2 min-h-[48px] rounded-lg px-3 text-base sm:min-h-0 sm:rounded-full sm:py-1.5 sm:text-sm"
                        >{{ __('public.donations.custom_amount') }}</button>
                    </div>

                    <x-text-input x-ref="amountInput" id="amount" type="number" inputmode="numeric" placeholder="{{ __('public.donations.amount_placeholder') }}" name="amount" min="1" step="1" class="mt-2 block w-full" x-model="amount" required />
                    <x-input-error :messages="$errors->get('amount')" class="mt-2" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <x-input-label for="donor_name" :value="__('public.donations.full_name')" />
                        <x-text-input id="donor_name" autocomplete="name" name="donor_name" placeholder="{{ __('public.donations.full_name_placeholder') }}" class="mt-1 block w-full" :value="old('donor_name')" required />
                        <x-input-error :messages="$errors->get('donor_name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="donor_phone" :value="__('public.donations.phone')" />
                        <x-text-input id="donor_phone" type="tel" autocomplete="tel" name="donor_phone" class="mt-1 block w-full" :value="old('donor_phone')" placeholder="01XXXXXXXXX" required />
                        <x-input-error :messages="$errors->get('donor_phone')" class="mt-2" />
                    </div>
                </div>

                <div>
                    <x-input-label for="donor_email" :value="__('public.donations.email_optional')" />
                    <x-text-input id="donor_email" type="email" placeholder="you@example.com" name="donor_email" class="mt-1 block w-full" :value="old('donor_email')" />
                    <x-input-error :messages="$errors->get('donor_email')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="donor_address" :value="__('public.donations.address_optional')" />
                    <x-textarea id="donor_address" name="donor_address" placeholder="{{ __('public.donations.address_placeholder') }}" class="mt-1 block w-full" rows="2">{{ old('donor_address') }}</x-textarea>
                    <x-input-error :messages="$errors->get('donor_address')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="donor_message" :value="__('public.donations.message_optional')" />
                    <x-textarea id="donor_message" name="donor_message" placeholder="{{ __('public.donations.message_placeholder') }}" class="mt-1 block w-full">{{ old('donor_message') }}</x-textarea>
                </div>

                <div class="flex items-start gap-3">
                    <input id="is_anonymous" type="checkbox" name="is_anonymous" value="1" class="mt-0.5 h-5 w-5 rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500" @checked(old('is_anonymous'))>
                    <label for="is_anonymous" class="text-sm text-black">
                        {{ __('public.donations.anonymous_label') }}
                    </label>
                </div>

                <div>
                    <x-button type="submit" class="max-sm:w-full">{{ __('nav.donate') }}</x-button>
                </div>
            </form>
        @endif
    </div>
</x-public-layout>

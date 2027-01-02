<x-public-layout :title="__('nav.become_member')" :description="__('public.membership.lead')">
    @php
        $input = 'mt-2 block min-h-[48px] w-full rounded-lg border-orange-200 bg-white px-4 text-base text-stone-900 shadow-none placeholder:text-stone-500 focus:border-orange-600 focus:ring-2 focus:ring-orange-200 aria-[invalid=true]:border-red-600';
        $label = 'block text-sm font-semibold text-orange-900';
        $optional = 'font-normal text-stone-600';
        $genders = ['' => __('Prefer not to say')] + collect(\App\Enums\Gender::cases())->mapWithKeys(fn ($gender) => [$gender->value => __(ucfirst($gender->value))])->all();
        $fields = ['full_name', 'phone', 'email', 'password', 'date_of_birth', 'gender', 'preferred_contribution_amount'];
        // Errors without a visible field (spam protection) are shown in the summary.
        $otherErrors = collect($errors->getMessages())->except($fields)->flatten()->unique();
    @endphp

    <div class="bg-orange-50/60 px-4 py-8 sm:px-6 sm:py-12 lg:px-8 lg:py-16">
        <div class="mx-auto grid max-w-6xl overflow-hidden rounded-3xl border border-orange-200 bg-white shadow-md lg:grid-cols-[5fr_6fr]">

            {{-- Why and how --}}
            <section class="flex flex-col bg-primary-900 px-6 py-8 text-white sm:px-10 sm:py-10 lg:py-12" aria-labelledby="membership-heading">
                <h1 id="membership-heading" class="text-3xl font-bold leading-snug sm:text-4xl sm:leading-snug">
                    {{ __('public.membership.headline') }} <span class="block text-orange-400">{{ __('public.membership.headline_accent') }}</span>
                </h1>
                <p class="mt-4 max-w-prose leading-relaxed text-white/85">{{ __('public.membership.lead') }}</p>

                <div class="mt-10 hidden lg:block">
                    <h2 class="text-sm font-semibold text-orange-300">{{ __('public.membership.how') }}</h2>
                    <ol class="mt-5">
                        @foreach (['apply', 'review', 'start'] as $step)
                            <li class="relative flex gap-4 pb-7 last:pb-0">
                                @unless ($loop->last)<span class="absolute bottom-0 left-[17px] top-9 w-px bg-white/20" aria-hidden="true"></span>@endunless
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-orange-400 text-sm font-bold text-orange-300" aria-hidden="true">{{ \App\Support\LocalizedDate::format(now()->setDate(2000, 1, $loop->iteration), pattern: 'j') }}</span>
                                <div class="pt-1">
                                    <h3 class="font-semibold">{{ __("public.membership.steps.$step.title") }}</h3>
                                    <p class="mt-1 text-sm leading-relaxed text-white/80">{{ __("public.membership.steps.$step.body") }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <img src="{{ asset('images/hero-children.jpg') }}" alt="{{ __('auth.login.photo_alt') }}" width="1920" height="1280" loading="lazy"
                     class="mt-10 hidden min-h-0 w-full flex-1 basis-56 rounded-2xl object-cover lg:block">
            </section>

            {{-- Form --}}
            <section class="px-6 py-8 sm:px-10 sm:py-10 lg:px-12 lg:py-12" aria-labelledby="membership-form-heading">
                <h2 id="membership-form-heading" class="text-2xl font-bold text-orange-900">{{ __('public.membership.form_title') }}</h2>
                <p class="mt-2 text-sm text-stone-700">
                    {{ __('public.membership.already_member') }}
                    <a href="{{ route('login') }}" class="rounded font-semibold text-orange-700 underline underline-offset-4 hover:text-orange-900">{{ __('Log in') }}</a>
                </p>

                @if ($errors->any())
                    <div class="mt-6 rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        <p class="font-semibold">{{ __('public.membership.check_fields') }}</p>
                        @foreach ($otherErrors as $error)<p class="mt-1">{{ $error }}</p>@endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('membership.store') }}" class="mt-8 space-y-6"
                      x-data="{ submitting: false }" @submit="submitting = true" @pageshow.window="submitting = false">
                    @csrf

                    {{-- Honeypot field: left visually hidden; real applicants never see or fill it --}}
                    <div class="absolute -left-[9999px]" aria-hidden="true">
                        <label for="{{ $honeypotField }}">Website</label>
                        <input type="text" id="{{ $honeypotField }}" name="{{ $honeypotField }}" tabindex="-1" autocomplete="off">
                    </div>
                    <input type="hidden" name="{{ $timestampField }}" value="{{ $renderedAtToken }}">

                    <div>
                        <label for="full_name" class="{{ $label }}">{{ __('Full name') }}</label>
                        <input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" placeholder="{{ __('Your full name') }}" autocomplete="name" maxlength="255" required
                               class="{{ $input }}" @error('full_name') aria-invalid="true" aria-describedby="full_name-error" @enderror>
                        <x-input-error id="full_name-error" :messages="$errors->get('full_name')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div>
                            <label for="phone" class="{{ $label }}">{{ __('Phone number') }}</label>
                            <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" autocomplete="tel" required
                                   class="{{ $input }}" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                            <x-input-error id="phone-error" :messages="$errors->get('phone')" class="mt-2" />
                        </div>
                        <div>
                            <label for="email" class="{{ $label }}">{{ __('Email') }} <span class="{{ $optional }}">({{ __('public.membership.optional') }})</span></label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" maxlength="255"
                                   class="{{ $input }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                            <x-input-error id="email-error" :messages="$errors->get('email')" class="mt-2" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <div x-data="{ show: false }">
                            <label for="password" class="{{ $label }}">{{ __('Password') }}</label>
                            <div class="relative">
                                <input id="password" name="password" type="password" :type="show ? 'text' : 'password'" placeholder="{{ __('At least 8 characters') }}" autocomplete="new-password" required
                                       class="{{ $input }} pr-12" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                                <button type="button" x-cloak @click="show = ! show" aria-controls="password" :aria-pressed="show.toString()" aria-label="{{ __('Show password') }}"
                                        class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-lg text-orange-700 hover:text-orange-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path x-show="show" d="m3 3 18 18" stroke-linecap="round"/></svg>
                                </button>
                            </div>
                            <x-input-error id="password-error" :messages="$errors->get('password')" class="mt-2" />
                        </div>
                        <div>
                            <label for="date_of_birth" class="{{ $label }}">{{ __('Date of birth') }}</label>
                            <input id="date_of_birth" name="date_of_birth" type="date" value="{{ old('date_of_birth') }}" max="{{ now()->subYears(18)->subDay()->toDateString() }}" autocomplete="bday" required
                                   class="{{ $input }}" aria-describedby="date_of_birth-hint @error('date_of_birth') date_of_birth-error @enderror" @error('date_of_birth') aria-invalid="true" @enderror>
                            <p id="date_of_birth-hint" class="mt-2 text-xs text-stone-600">{{ __('public.membership.age_hint') }}</p>
                            <x-input-error id="date_of_birth-error" :messages="$errors->get('date_of_birth')" class="mt-2" />
                        </div>
                    </div>

                    <fieldset>
                        <legend class="{{ $label }}">{{ __('Gender') }} <span class="{{ $optional }}">({{ __('public.membership.optional') }})</span></legend>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($genders as $value => $name)
                                <label class="cursor-pointer">
                                    <input type="radio" name="gender" value="{{ $value }}" class="peer sr-only" @checked((string) old('gender') === (string) $value)>
                                    <span class="flex min-h-[44px] items-center rounded-full border border-orange-200 px-4 text-sm font-medium text-stone-900 hover:border-orange-500 peer-checked:border-orange-700 peer-checked:bg-orange-700 peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-orange-500 peer-focus-visible:ring-offset-2">{{ $name }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-input-error :messages="$errors->get('gender')" class="mt-2" />
                    </fieldset>

                    <div x-data="{ amount: @js((string) old('preferred_contribution_amount', '')) }">
                        <label for="preferred_contribution_amount" class="{{ $label }}">{{ __('Preferred monthly contribution (BDT)') }} <span class="{{ $optional }}">({{ __('public.membership.optional') }})</span></label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-stone-700" aria-hidden="true">৳</span>
                            <input id="preferred_contribution_amount" name="preferred_contribution_amount" type="number" inputmode="decimal" min="0" max="1000000" step="0.01" value="{{ old('preferred_contribution_amount') }}" x-model="amount" placeholder="{{ __('e.g. 500') }}"
                                   class="{{ $input }} pl-9" @error('preferred_contribution_amount') aria-invalid="true" aria-describedby="contribution-error" @enderror>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-2" role="group" aria-label="{{ __('public.membership.suggested') }}" x-cloak>
                            @foreach ([200, 500, 1000, 2000] as $suggestion)
                                <button type="button" @click="amount = '{{ $suggestion }}'" :aria-pressed="(Number(amount) === {{ $suggestion }}).toString()"
                                        :class="Number(amount) === {{ $suggestion }} ? 'border-orange-700 bg-orange-50 text-orange-900' : 'border-orange-200 text-stone-900 hover:border-orange-500'"
                                        class="min-h-[44px] rounded-full border px-4 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500">{{ \App\Support\Money::format($suggestion) }}</button>
                            @endforeach
                        </div>
                        <x-input-error id="contribution-error" :messages="$errors->get('preferred_contribution_amount')" class="mt-2" />
                    </div>

                    <div class="border-t border-orange-100 pt-6">
                        <button type="submit" :disabled="submitting"
                                class="flex min-h-[52px] w-full items-center justify-center rounded-lg bg-orange-700 px-6 text-base font-semibold text-white transition hover:bg-orange-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500 focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-60">{{ __('Submit Application') }}</button>
                        <p class="mt-4 text-xs leading-relaxed text-stone-600">{{ __('By submitting, you confirm that this information is accurate and agree to Taqwa Welfare Foundation reviewing your application.') }}</p>
                        <p class="mt-4 text-sm text-stone-700">
                            {{ __('public.membership.already_applied') }}
                            <a href="{{ route('membership.status') }}" class="rounded font-semibold text-orange-700 underline underline-offset-4 hover:text-orange-900">{{ __('Check application status') }}</a>
                        </p>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-public-layout>

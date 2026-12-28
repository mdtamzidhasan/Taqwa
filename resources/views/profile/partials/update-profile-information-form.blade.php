<section aria-labelledby="profile-information-heading">
    <header>
        <h2 id="profile-information-heading" class="text-lg font-semibold text-orange-800">{{ __('Profile Information') }}</h2>
        <p class="mt-2 text-sm leading-relaxed text-gray-600">{{ __('member-profile.intro') }}</p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-8">
        @csrf
        @method('patch')

        @if ($errors->any())
            <x-alert type="error" role="alert">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <fieldset>
            <legend class="mb-5 text-base font-semibold text-orange-800">{{ __('Account details') }}</legend>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <x-input-label for="name" :value="__('Name')" />
                    <x-text-input id="name" name="name" :placeholder="__('Full name')" type="text" class="mt-2 block w-full" :value="old('name', $user->name)" maxlength="255" required autocomplete="name" />
                    <x-input-error class="mt-2" :messages="$errors->get('name')" />
                </div>
                <div>
                    <x-input-label for="phone" :value="__('Phone number')" />
                    <x-text-input id="phone" name="phone" placeholder="01XXXXXXXXX" type="tel" class="mt-2 block w-full" :value="old('phone', $user->phone)" required autocomplete="tel" />
                    <x-input-error class="mt-2" :messages="$errors->get('phone')" />
                </div>
                <div>
                    <x-input-label for="email" :value="__('Email (optional)')" />
                    <x-text-input id="email" name="email" placeholder="you@example.com" type="email" class="mt-2 block w-full" :value="old('email', $user->email)" maxlength="255" autocomplete="email" />
                    <x-input-error class="mt-2" :messages="$errors->get('email')" />
                    @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                        <p class="mt-2 text-sm text-gray-700">{{ __('Your email address is unverified.') }}
                            <button form="send-verification" class="rounded text-orange-700 underline focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500">{{ __('Click here to re-send the verification email.') }}</button>
                        </p>
                        @if (session('status') === 'verification-link-sent')
                            <p class="mt-2 text-sm font-medium text-green-800" role="status">{{ __('A new verification link has been sent to your email address.') }}</p>
                        @endif
                    @endif
                </div>
                <div>
                    <x-input-label for="preferred_locale" :value="__('Preferred language')" />
                    <x-select id="preferred_locale" name="preferred_locale" class="mt-2 block w-full" required>
                        <option value="bn" @selected(old('preferred_locale', $user->preferred_locale) === 'bn')>{{ __('nav.bangla') }}</option>
                        <option value="en" @selected(old('preferred_locale', $user->preferred_locale) === 'en')>{{ __('nav.english') }}</option>
                    </x-select>
                    <x-input-error class="mt-2" :messages="$errors->get('preferred_locale')" />
                </div>
            </div>
        </fieldset>

        <x-member-profile-fields :profile="$user->memberProfile" />

        <div class="flex flex-wrap items-center gap-4 border-t border-gray-200 pt-6">
            <x-primary-button>{{ __('Save changes') }}</x-primary-button>
            @if (session('status') === 'profile-updated')
                <p class="text-sm font-medium text-green-800" role="status">{{ __('member-profile.saved') }}</p>
            @endif
        </div>
    </form>
</section>

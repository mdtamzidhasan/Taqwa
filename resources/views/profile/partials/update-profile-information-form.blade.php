<form id="send-verification" method="post" action="{{ route('verification.send') }}" class="hidden">
    @csrf
</form>

<form method="post" action="{{ route('profile.update') }}" class="space-y-6">
    @csrf
    @method('patch')

    <x-admin.card :title="__('Account details')" :description="__('member-profile.intro')" icon="profile">
        <div class="grid gap-5 md:grid-cols-2">
            <x-admin.input name="name" :label="__('Name')" :placeholder="__('Full name')" :value="old('name', $user->name)" maxlength="255" required autocomplete="name" />
            <x-admin.input name="phone" type="tel" :label="__('Phone number')" placeholder="01XXXXXXXXX" :value="old('phone', $user->phone)" required autocomplete="tel" />
            <div class="min-w-0">
                <x-admin.input name="email" type="email" :label="__('Email (optional)')" placeholder="you@example.com" :value="old('email', $user->email)" maxlength="255" autocomplete="email" />
                @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                    <p class="mt-1.5 text-xs text-stone-600">{{ __('Your email address is unverified.') }}
                        <button form="send-verification" class="rounded font-semibold text-orange-700 underline hover:text-orange-800">{{ __('Click here to re-send the verification email.') }}</button>
                    </p>
                @endif
            </div>
            <x-admin.select name="preferred_locale" :label="__('Preferred language')" required>
                <option value="bn" @selected(old('preferred_locale', $user->preferred_locale) === 'bn')>{{ __('nav.bangla') }}</option>
                <option value="en" @selected(old('preferred_locale', $user->preferred_locale) === 'en')>{{ __('nav.english') }}</option>
            </x-admin.select>
            <div class="md:col-span-2">
                <x-admin.input name="current_password" type="password" :label="__('Current Password')" :placeholder="__('Current Password')" :hint="__('member-profile.confirm_contact_changes')" autocomplete="current-password" />
            </div>
        </div>
    </x-admin.card>

    <x-admin.member-profile-fields :profile="$user->memberProfile" />

    <x-admin.form-actions>
        <x-admin.button type="submit" icon="check">{{ __('Save changes') }}</x-admin.button>
    </x-admin.form-actions>
</form>

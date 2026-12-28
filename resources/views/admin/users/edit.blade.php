<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('Edit User') }}</h1>
    </x-slot>

    @php
        $user = $targetUser;
        $profile = $user->memberProfile;
    @endphp

    <div class="mb-4">
        <a href="{{ route('admin.users.show', $user) }}" class="text-sm font-medium text-black hover:text-orange-700">&larr; {{ __('Back to user details') }}</a>
    </div>

    @if ($errors->any())
        <x-alert type="error" class="mb-6 max-w-5xl">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-6 max-w-5xl">
        @csrf
        @method('PUT')

        {{-- Account --}}
        <div class="bg-white rounded-xl border border-gray-200">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-base font-bold text-black">{{ __('Account details') }}</h2>
            </div>

            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <x-input-label for="name" :value="__('Name')" />
                    <x-text-input id="name" name="name" placeholder="{{ __('Full name') }}" class="mt-1 block w-full" :value="old('name', $user->name)" required />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="phone" :value="__('Phone number')" />
                    <x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="old('phone', $user->phone)" placeholder="01XXXXXXXXX" required />
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="email" :value="__('Email (optional)')" />
                    <x-text-input id="email" type="email" placeholder="you@example.com" name="email" class="mt-1 block w-full" :value="old('email', $user->email)" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="status" :value="__('Status')" />
                    <x-select id="status" name="status" class="mt-1 block w-full" required>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(old('status', $user->status?->value) === $status->value)>{{ __(ucfirst($status->value)) }}</option>
                        @endforeach
                    </x-select>
                    <x-input-error :messages="$errors->get('status')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="preferred_locale" :value="__('Preferred language')" />
                    <x-select id="preferred_locale" name="preferred_locale" class="mt-1 block w-full" required>
                        <option value="bn" @selected(old('preferred_locale', $user->preferred_locale) === 'bn')>{{ __('nav.bangla') }}</option>
                        <option value="en" @selected(old('preferred_locale', $user->preferred_locale) === 'en')>{{ __('nav.english') }}</option>
                    </x-select>
                    <x-input-error :messages="$errors->get('preferred_locale')" class="mt-2" />
                </div>
            </div>
        </div>

        <div class="space-y-8 rounded-xl border border-gray-200 bg-white p-6">
            <x-member-profile-fields :profile="$profile" />
        </div>

        <div class="flex items-center gap-3">
            <x-button type="submit">{{ __('Save changes') }}</x-button>
            <a href="{{ route('admin.users.show', $user) }}" class="text-sm font-medium text-black hover:text-orange-700">{{ __('Cancel') }}</a>
        </div>
    </form>
</x-admin-layout>

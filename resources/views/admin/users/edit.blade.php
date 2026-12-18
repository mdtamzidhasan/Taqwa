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

        {{-- Personal --}}
        <div class="bg-white rounded-xl border border-gray-200">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-base font-bold text-black">{{ __('Personal details') }}</h2>
            </div>

            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <x-input-label for="full_name_bn" :value="__('Full name (Bangla)')" />
                    <x-text-input id="full_name_bn" name="full_name_bn" placeholder="{{ __('Full name in Bangla') }}" class="mt-1 block w-full" :value="old('full_name_bn', $profile?->full_name_bn)" />
                    <x-input-error :messages="$errors->get('full_name_bn')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="date_of_birth" :value="__('Date of birth')" />
                    <x-text-input id="date_of_birth" type="date" name="date_of_birth" class="mt-1 block w-full" :value="old('date_of_birth', $profile?->date_of_birth?->format('Y-m-d'))" />
                    <x-input-error :messages="$errors->get('date_of_birth')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="gender" :value="__('Gender')" />
                    <x-select id="gender" name="gender" class="mt-1 block w-full">
                        <option value="">{{ __('Prefer not to say') }}</option>
                        @foreach ($genders as $gender)
                            <option value="{{ $gender->value }}" @selected(old('gender', $profile?->gender?->value) === $gender->value)>{{ __(ucfirst($gender->value)) }}</option>
                        @endforeach
                    </x-select>
                    <x-input-error :messages="$errors->get('gender')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="occupation" :value="__('Occupation')" />
                    <x-text-input id="occupation" name="occupation" placeholder="{{ __('e.g. Teacher, Business, Student') }}" class="mt-1 block w-full" :value="old('occupation', $profile?->occupation)" />
                    <x-input-error :messages="$errors->get('occupation')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="present_address" :value="__('Present address')" />
                    <x-textarea id="present_address" name="present_address" placeholder="{{ __('House, road, area, upazila, district') }}" class="mt-1 block w-full" rows="2">{{ old('present_address', $profile?->present_address) }}</x-textarea>
                    <x-input-error :messages="$errors->get('present_address')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="permanent_address" :value="__('Permanent address')" />
                    <x-textarea id="permanent_address" name="permanent_address" placeholder="{{ __('Village, post office, upazila, district') }}" class="mt-1 block w-full" rows="2">{{ old('permanent_address', $profile?->permanent_address) }}</x-textarea>
                    <x-input-error :messages="$errors->get('permanent_address')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="emergency_contact_name" :value="__('Emergency contact name')" />
                    <x-text-input id="emergency_contact_name" name="emergency_contact_name" placeholder="{{ __('Name of a relative or friend') }}" class="mt-1 block w-full" :value="old('emergency_contact_name', $profile?->emergency_contact_name)" />
                    <x-input-error :messages="$errors->get('emergency_contact_name')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="emergency_contact_phone" :value="__('Emergency contact phone')" />
                    <x-text-input id="emergency_contact_phone" name="emergency_contact_phone" placeholder="01XXXXXXXXX" class="mt-1 block w-full" :value="old('emergency_contact_phone', $profile?->emergency_contact_phone)" />
                    <x-input-error :messages="$errors->get('emergency_contact_phone')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="identity_document_type" :value="__('Identity document type')" />
                    <x-select id="identity_document_type" name="identity_document_type" class="mt-1 block w-full">
                        <option value="">{{ __('None') }}</option>
                        @foreach ($identityDocumentTypes as $type)
                            <option value="{{ $type->value }}" @selected(old('identity_document_type', $profile?->identity_document_type?->value) === $type->value)>{{ __(str($type->value)->replace('_', ' ')->title()->toString()) }}</option>
                        @endforeach
                    </x-select>
                    <x-input-error :messages="$errors->get('identity_document_type')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="identity_document_number" :value="__('Identity document number')" />
                    <x-text-input id="identity_document_number" name="identity_document_number" placeholder="{{ __('Number on your NID, birth certificate or passport') }}" class="mt-1 block w-full" :value="old('identity_document_number', $profile?->identity_document_number)" />
                    <x-input-error :messages="$errors->get('identity_document_number')" class="mt-2" />
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <x-button type="submit">{{ __('Save changes') }}</x-button>
            <a href="{{ route('admin.users.show', $user) }}" class="text-sm font-medium text-black hover:text-orange-700">{{ __('Cancel') }}</a>
        </div>
    </form>
</x-admin-layout>

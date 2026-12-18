<x-public-layout>
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <h1 class="text-2xl font-semibold text-black">{{ __('nav.become_member') }}</h1>
        <p class="mt-2 text-sm text-black">
            {{ __('Submit a membership application below. This is a request for review, not an account registration — you will be able to log in only after an administrator approves your application.') }}
        </p>

        @if ($errors->any())
            <x-alert type="error" class="mt-6">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form method="POST" action="{{ route('membership.store') }}" class="mt-8 space-y-6" enctype="multipart/form-data">
            @csrf

            {{-- Honeypot field: left visually hidden; real applicants never see or fill it --}}
            <div class="absolute -left-[9999px]" aria-hidden="true">
                <label for="{{ $honeypotField }}">Website</label>
                <input type="text" id="{{ $honeypotField }}" name="{{ $honeypotField }}" tabindex="-1" autocomplete="off">
            </div>
            <input type="hidden" name="{{ $timestampField }}" value="{{ $renderedAtToken }}">

            <div>
                <x-input-label for="full_name" :value="__('Full name')" />
                <x-text-input id="full_name" name="full_name" placeholder="{{ __('Your full name') }}" class="mt-1 block w-full" :value="old('full_name')" required autofocus />
                <x-input-error :messages="$errors->get('full_name')" class="mt-2" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <x-input-label for="phone" :value="__('Phone number')" />
                    <x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="old('phone')" placeholder="01XXXXXXXXX" required />
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="email" :value="__('Email (optional)')" />
                    <x-text-input id="email" type="email" placeholder="you@example.com" name="email" class="mt-1 block w-full" :value="old('email')" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <x-input-label for="password" :value="__('Password')" />
                    <x-text-input id="password" type="password" placeholder="{{ __('At least 8 characters') }}" name="password" class="mt-1 block w-full" required />
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="password_confirmation" :value="__('Confirm password')" />
                    <x-text-input id="password_confirmation" type="password" placeholder="{{ __('Type the password again') }}" name="password_confirmation" class="mt-1 block w-full" required />
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <x-input-label for="date_of_birth" :value="__('Date of birth')" />
                    <x-text-input id="date_of_birth" type="date" name="date_of_birth" class="mt-1 block w-full" :value="old('date_of_birth')" required />
                    <x-input-error :messages="$errors->get('date_of_birth')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="gender" :value="__('Gender (optional)')" />
                    <x-select id="gender" name="gender" class="mt-1 block w-full">
                        <option value="">{{ __('Prefer not to say') }}</option>
                        @foreach (\App\Enums\Gender::cases() as $gender)
                            <option value="{{ $gender->value }}" @selected(old('gender') === $gender->value)>{{ __(ucfirst($gender->value)) }}</option>
                        @endforeach
                    </x-select>
                </div>
            </div>

            <div>
                <x-input-label for="occupation" :value="__('Occupation')" />
                <x-text-input id="occupation" name="occupation" placeholder="{{ __('e.g. Teacher, Business, Student') }}" class="mt-1 block w-full" :value="old('occupation')" required />
                <x-input-error :messages="$errors->get('occupation')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="present_address" :value="__('Present address')" />
                <x-textarea id="present_address" name="present_address" placeholder="{{ __('House, road, area, upazila, district') }}" class="mt-1 block w-full" required>{{ old('present_address') }}</x-textarea>
                <x-input-error :messages="$errors->get('present_address')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="permanent_address" :value="__('Permanent address')" />
                <x-textarea id="permanent_address" name="permanent_address" placeholder="{{ __('Village, post office, upazila, district') }}" class="mt-1 block w-full" required>{{ old('permanent_address') }}</x-textarea>
                <x-input-error :messages="$errors->get('permanent_address')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="reason_for_joining" :value="__('Reason for joining')" />
                <x-textarea id="reason_for_joining" name="reason_for_joining" placeholder="{{ __('Tell us briefly why you want to join') }}" class="mt-1 block w-full" required>{{ old('reason_for_joining') }}</x-textarea>
                <x-input-error :messages="$errors->get('reason_for_joining')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="preferred_locale" :value="__('Preferred language')" />
                <x-select id="preferred_locale" name="preferred_locale" class="mt-1 block w-full" required>
                    <option value="bn" @selected(old('preferred_locale', app()->getLocale()) === 'bn')>{{ __('nav.bangla') }}</option>
                    <option value="en" @selected(old('preferred_locale', app()->getLocale()) === 'en')>{{ __('nav.english') }}</option>
                </x-select>
                <x-input-error :messages="$errors->get('preferred_locale')" class="mt-2" />
            </div>

            <fieldset class="border-t border-gray-200 pt-6">
                <legend class="text-sm font-semibold text-black">{{ __('Optional details') }}</legend>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <x-input-label for="emergency_contact_name" :value="__('Emergency contact name')" />
                        <x-text-input id="emergency_contact_name" name="emergency_contact_name" placeholder="{{ __('Name of a relative or friend') }}" class="mt-1 block w-full" :value="old('emergency_contact_name')" />
                    </div>

                    <div>
                        <x-input-label for="emergency_contact_phone" :value="__('Emergency contact phone')" />
                        <x-text-input id="emergency_contact_phone" name="emergency_contact_phone" placeholder="01XXXXXXXXX" class="mt-1 block w-full" :value="old('emergency_contact_phone')" />
                    </div>
                </div>

                <div class="mt-4">
                    <x-input-label for="preferred_contribution_amount" :value="__('Preferred monthly contribution (BDT)')" />
                    <x-text-input id="preferred_contribution_amount" type="number" placeholder="{{ __('e.g. 500') }}" step="0.01" min="0" name="preferred_contribution_amount" class="mt-1 block w-full sm:w-48" :value="old('preferred_contribution_amount')" />
                </div>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <x-input-label for="identity_document_type" :value="__('Identity document type')" />
                        <x-select id="identity_document_type" name="identity_document_type" class="mt-1 block w-full">
                            <option value="">{{ __('None') }}</option>
                            @foreach (\App\Enums\IdentityDocumentType::cases() as $type)
                                <option value="{{ $type->value }}" @selected(old('identity_document_type') === $type->value)>{{ __(ucfirst(str_replace('_', ' ', $type->value))) }}</option>
                            @endforeach
                        </x-select>
                    </div>

                    <div>
                        <x-input-label for="identity_document_number" :value="__('Identity document number')" />
                        <x-text-input id="identity_document_number" name="identity_document_number" placeholder="{{ __('Number on your NID, birth certificate or passport') }}" class="mt-1 block w-full" :value="old('identity_document_number')" />
                        <x-input-error :messages="$errors->get('identity_document_number')" class="mt-2" />
                    </div>
                </div>

                @if (config('membership.identity_document_uploads_enabled'))
                    <div class="mt-4">
                        <x-input-label for="identity_document_file" :value="__('Upload identity document (optional)')" />
                        <input id="identity_document_file" type="file" name="identity_document_file" class="mt-1 block w-full text-sm">
                        <x-input-error :messages="$errors->get('identity_document_file')" class="mt-2" />
                    </div>
                @endif
            </fieldset>

            <div class="flex items-start gap-2">
                <input id="agreement" type="checkbox" name="agreement" value="1" class="mt-1 rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500" required>
                <label for="agreement" class="text-sm text-black">
                    {{ __('I confirm that the information provided is accurate and I agree to Taqwa Welfare Foundation reviewing my application.') }}
                </label>
            </div>
            <x-input-error :messages="$errors->get('agreement')" class="-mt-4" />

            <div>
                <x-button type="submit">{{ __('Submit Application') }}</x-button>
            </div>
        </form>
    </div>
</x-public-layout>

@props(['profile' => null])

@php
    $groups = [
        'personal' => [
            ['full_name_bn', 'text', 255, 'name'],
            ['date_of_birth', 'date', null, 'bday'],
            ['gender', 'select', null, 'sex'],
            ['bio', 'textarea', 2000, null],
        ],
        'professional' => [
            ['occupation', 'text', 255, null],
            ['position', 'text', 255, 'organization-title'],
            ['company', 'text', 255, 'organization'],
            ['website', 'url', 500, 'url'],
        ],
        'address' => [
            ['present_address', 'textarea', 1000, 'street-address'],
            ['permanent_address', 'textarea', 1000, null],
            ['city', 'text', 100, 'address-level2'],
            ['district', 'text', 100, 'address-level1'],
            ['postal_code', 'text', 20, 'postal-code'],
            ['country', 'text', 100, 'country-name'],
        ],
        'emergency' => [
            ['emergency_contact_name', 'text', 255, null],
            ['emergency_contact_phone', 'tel', 30, null],
        ],
        'identity' => [
            ['identity_document_type', 'select', null, null],
            ['identity_document_number', 'text', 100, null],
        ],
    ];
@endphp

@foreach ($groups as $group => $fields)
    <fieldset class="border-t border-gray-200 pt-6">
        <legend class="px-1 text-base font-semibold text-orange-800">{{ __('member-profile.sections.'.$group) }}</legend>
        <p class="mb-5 text-sm leading-relaxed text-gray-600">{{ __('member-profile.descriptions.'.$group) }}</p>
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            @foreach ($fields as [$field, $type, $maxLength, $autocomplete])
                @php
                    $value = $profile?->{$field};
                    if ($value instanceof \BackedEnum) $value = $value->value;
                    if ($field === 'date_of_birth') $value = $profile?->date_of_birth?->format('Y-m-d');
                @endphp
                <div @class(['sm:col-span-2' => $field === 'bio'])>
                    <x-input-label :for="$field" :value="__('member-profile.fields.'.$field)" />
                    @if ($type === 'select')
                        <x-select :id="$field" :name="$field" class="mt-2 block w-full" :autocomplete="$autocomplete"
                                  :aria-invalid="$errors->has($field) ? 'true' : null" :aria-describedby="$errors->has($field) ? $field.'-error' : null">
                            <option value="">{{ $field === 'gender' ? __('Prefer not to say') : __('None') }}</option>
                            @foreach (($field === 'gender' ? \App\Enums\Gender::cases() : \App\Enums\IdentityDocumentType::cases()) as $option)
                                <option value="{{ $option->value }}" @selected(old($field, $value) === $option->value)>{{ __(str($option->value)->replace('_', ' ')->title()->toString()) }}</option>
                            @endforeach
                        </x-select>
                    @elseif ($type === 'textarea')
                        <x-textarea :id="$field" :name="$field" rows="3" class="mt-2 block w-full" :maxlength="$maxLength" :autocomplete="$autocomplete"
                                    :placeholder="__('member-profile.placeholders.'.$field)" :aria-invalid="$errors->has($field) ? 'true' : null" :aria-describedby="$errors->has($field) ? $field.'-error' : null">{{ old($field, $value) }}</x-textarea>
                    @else
                        <x-text-input :id="$field" :name="$field" :type="$type" class="mt-2 block w-full" :value="old($field, $value)" :maxlength="$maxLength" :autocomplete="$autocomplete"
                                      :max="$type === 'date' ? now()->subDay()->toDateString() : null" :placeholder="$type !== 'date' ? __('member-profile.placeholders.'.$field) : null"
                                      :aria-invalid="$errors->has($field) ? 'true' : null" :aria-describedby="$errors->has($field) ? $field.'-error' : null" />
                    @endif
                    <x-input-error :id="$field.'-error'" class="mt-2" :messages="$errors->get($field)" />
                </div>
            @endforeach
        </div>
    </fieldset>
@endforeach

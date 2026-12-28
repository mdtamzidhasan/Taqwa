@props(['profile' => null])

{{-- Profile fields for the admin user form and the member profile page, one card per group. --}}
@php
    $groups = [
        'personal' => ['identification', [
            ['full_name_bn', 'text', 255, 'name'],
            ['date_of_birth', 'date', null, 'bday'],
            ['gender', 'select', null, 'sex'],
            ['bio', 'textarea', 2000, null],
        ]],
        'professional' => ['briefcase', [
            ['occupation', 'text', 255, null],
            ['position', 'text', 255, 'organization-title'],
            ['company', 'text', 255, 'organization'],
            ['website', 'url', 500, 'url'],
        ]],
        'address' => ['map-pin', [
            ['present_address', 'textarea', 1000, 'street-address'],
            ['permanent_address', 'textarea', 1000, null],
            ['city', 'text', 100, 'address-level2'],
            ['district', 'text', 100, 'address-level1'],
            ['postal_code', 'text', 20, 'postal-code'],
            ['country', 'text', 100, 'country-name'],
        ]],
        'emergency' => ['phone', [
            ['emergency_contact_name', 'text', 255, null],
            ['emergency_contact_phone', 'tel', 30, null],
        ]],
        'identity' => ['finger', [
            ['identity_document_type', 'select', null, null],
            ['identity_document_number', 'text', 100, null],
        ]],
    ];
@endphp

@foreach ($groups as $group => [$icon, $fields])
    <x-admin.card :title="__('member-profile.sections.'.$group)" :description="__('member-profile.descriptions.'.$group)" :icon="$icon">
        <div class="grid gap-5 md:grid-cols-2">
            @foreach ($fields as [$field, $type, $maxLength, $autocomplete])
                @php
                    $value = $profile?->{$field};
                    if ($value instanceof \BackedEnum) $value = $value->value;
                    if ($field === 'date_of_birth') $value = $profile?->date_of_birth?->format('Y-m-d');
                    $label = __('member-profile.fields.'.$field);
                @endphp
                @if ($type === 'select')
                    <x-admin.select :name="$field" :label="$label" :autocomplete="$autocomplete">
                        <option value="">{{ $field === 'gender' ? __('Prefer not to say') : __('None') }}</option>
                        @foreach (($field === 'gender' ? \App\Enums\Gender::cases() : \App\Enums\IdentityDocumentType::cases()) as $option)
                            <option value="{{ $option->value }}" @selected(old($field, $value) === $option->value)>{{ __(str($option->value)->replace('_', ' ')->title()->toString()) }}</option>
                        @endforeach
                    </x-admin.select>
                @elseif ($type === 'textarea')
                    <x-admin.textarea :name="$field" :label="$label" rows="3" :value="old($field, $value)" :maxlength="$maxLength" :autocomplete="$autocomplete" :placeholder="__('member-profile.placeholders.'.$field)" :wrap="$field === 'bio' ? 'md:col-span-2' : ''" />
                @else
                    <x-admin.input :name="$field" :label="$label" :type="$type" :value="old($field, $value)" :maxlength="$maxLength" :autocomplete="$autocomplete"
                                   :max="$type === 'date' ? now()->subDay()->toDateString() : null" :placeholder="$type !== 'date' ? __('member-profile.placeholders.'.$field) : null" />
                @endif
            @endforeach
        </div>
    </x-admin.card>
@endforeach

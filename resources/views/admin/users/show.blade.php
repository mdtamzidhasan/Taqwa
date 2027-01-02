<x-admin-layout :title="$targetUser->name" :breadcrumbs="[[__('Users'), route('admin.users.index')], [$targetUser->name]]">
    @php
        $user = $targetUser;
        $profile = $user->memberProfile;
        $dash = '—';
        $date = fn ($value, $pattern = 'j F, Y') => $value ? \App\Support\LocalizedDate::format($value, pattern: $pattern) : $dash;

        $account = [
            __('Member code') => $user->member_code ?: $dash,
            __('Name') => $user->name,
            __('Phone number') => $user->phone ?: $dash,
            __('Email') => $user->email ?: $dash,
            __('Preferred language') => $user->preferred_locale === 'en' ? __('nav.english') : __('nav.bangla'),
            __('Approved on') => $date($user->approved_at),
            __('admin.member_types.title') => $user->member_type->label(),
            __('admin.users.contribution_start') => $user->isMonthlyDonor() ? $date($user->contributionStartMonth(), 'F Y') : $dash,
            __('Registered on') => $date($user->created_at),
            __('Last login') => $date($user->last_login_at, 'j F, Y, g:i a'),
            __('Donations') => $donationCount,
        ];

        $f = fn (string $field) => __('member-profile.fields.'.$field);
        $sections = $profile ? [
            [__('Personal details'), 'identification', [
                __('Full name (Bangla)') => $profile->full_name_bn,
                __('Date of birth') => $date($profile->date_of_birth),
                __('Gender') => $profile->gender ? __(ucfirst($profile->gender->value)) : $dash,
                $f('bio') => $profile->bio,
            ]],
            [__('member-profile.sections.professional'), 'briefcase', [
                __('Occupation') => $profile->occupation,
                $f('position') => $profile->position,
                $f('company') => $profile->company,
                $f('website') => $profile->website,
            ]],
            [__('member-profile.sections.address'), 'map-pin', [
                __('Present address') => $profile->present_address,
                __('Permanent address') => $profile->permanent_address,
                $f('city') => $profile->city,
                $f('district') => $profile->district,
                $f('postal_code') => $profile->postal_code,
                $f('country') => $profile->country,
            ]],
            [__('member-profile.sections.emergency'), 'phone', [
                __('Emergency contact name') => $profile->emergency_contact_name,
                __('Emergency contact phone') => $profile->emergency_contact_phone,
            ]],
            [__('member-profile.sections.identity'), 'finger', [
                __('Identity document type') => $profile->identity_document_type ? __(str($profile->identity_document_type->value)->replace('_', ' ')->title()->toString()) : $dash,
                __('Identity document number') => $profile->identity_document_number,
            ]],
        ] : [];
    @endphp

    <x-admin.page-header :title="$user->name" :back="route('admin.users.index')" :backLabel="__('Back to users')">
        <x-slot name="media"><x-admin.avatar size="lg" :name="$user->name" class="hidden sm:inline-flex" /></x-slot>
        <x-slot name="meta">
            @if ($user->status)<x-admin.status :value="$user->status" />@endif
            @foreach ($user->roles as $role)<x-admin.badge icon="shield">{{ $role->name }}</x-admin.badge>@endforeach
            @if ($user->phone)<x-admin.contact-line icon="phone">{{ $user->phone }}</x-admin.contact-line>@endif
            @if ($user->email)<x-admin.contact-line icon="envelope">{{ $user->email }}</x-admin.contact-line>@endif
        </x-slot>
        <x-slot name="actions">
            @can('payment.record')
                <x-admin.button variant="secondary" icon="credit-card" :href="route('admin.manual-payments.create', ['user' => $user->id])">{{ __('admin.manual_payment.title') }}</x-admin.button>
            @endcan
            @can('update', $user)
                <x-admin.button icon="edit" :href="route('admin.users.edit', $user)">{{ __('Edit') }}</x-admin.button>
            @endcan
            @can('user.assign-role')
                <x-admin.button variant="secondary" icon="shield" :href="route('admin.users.roles.edit', $user)">{{ __('admin.users.manage_roles') }}</x-admin.button>
            @endcan
            @can('delete', $user)
                @unless ($user->is(auth()->user()))
                    <x-admin.button variant="danger-outline" icon="trash" x-data @click="$dispatch('open-modal', 'confirm-delete-user')">{{ __('Delete') }}</x-admin.button>
                @endunless
            @endcan
        </x-slot>
    </x-admin.page-header>

    <x-admin.card :title="__('Account details')" icon="profile">
        <x-admin.details :items="$account" :columns="3" />
    </x-admin.card>

    @if ($sections)
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            @foreach ($sections as [$heading, $icon, $items])
                <x-admin.card :title="$heading" :icon="$icon"><x-admin.details :items="$items" /></x-admin.card>
            @endforeach
        </div>
    @else
        <x-admin.card :title="__('Personal details')" icon="identification" flush>
            <x-admin.empty-state compact icon="identification" :title="__('No personal details have been added for this user.')" />
        </x-admin.card>
    @endif

    @can('delete', $user)
        <x-admin.modal name="confirm-delete-user" icon="trash" :title="__('Delete this user?')" :description="__(':name will no longer be able to log in. Their donations and history are kept.', ['name' => $user->name])">
            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="mt-5 flex flex-wrap justify-end gap-2">
                @csrf
                @method('DELETE')
                <x-admin.button variant="secondary" @click="$dispatch('close-modal', 'confirm-delete-user')">{{ __('Cancel') }}</x-admin.button>
                <x-admin.button type="submit" variant="danger">{{ __('Delete') }}</x-admin.button>
            </form>
        </x-admin.modal>
    @endcan
</x-admin-layout>

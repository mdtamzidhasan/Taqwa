<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('User Details') }}</h1>
    </x-slot>

    @php
        $user = $targetUser;
        $profile = $user->memberProfile;
        $dash = '—';
        $date = fn ($value, $pattern = 'j F, Y') => $value ? \App\Support\LocalizedDate::format($value, pattern: $pattern) : $dash;

        $statusColor = match ($user->status) {
            \App\Enums\UserStatus::Active => 'green',
            \App\Enums\UserStatus::Suspended => 'red',
            default => 'gray',
        };

        $account = [
            __('Member code') => $user->member_code ?: $dash,
            __('Name') => $user->name,
            __('Phone number') => $user->phone ?: $dash,
            __('Email') => $user->email ?: $dash,
            __('Preferred language') => $user->preferred_locale === 'en' ? __('nav.english') : __('nav.bangla'),
            __('Approved on') => $date($user->approved_at),
            __('Registered on') => $date($user->created_at),
            __('Last login') => $date($user->last_login_at, 'j F, Y, g:i a'),
            __('Donations') => $donationCount,
        ];

        $personal = $profile ? [
            __('Full name (Bangla)') => $profile->full_name_bn ?: $dash,
            __('Date of birth') => $date($profile->date_of_birth),
            __('Gender') => $profile->gender ? __(ucfirst($profile->gender->value)) : $dash,
            __('Occupation') => $profile->occupation ?: $dash,
            __('member-profile.fields.position') => $profile->position ?: $dash,
            __('member-profile.fields.company') => $profile->company ?: $dash,
            __('member-profile.fields.website') => $profile->website ?: $dash,
            __('member-profile.fields.bio') => $profile->bio ?: $dash,
            __('member-profile.fields.city') => $profile->city ?: $dash,
            __('member-profile.fields.district') => $profile->district ?: $dash,
            __('member-profile.fields.postal_code') => $profile->postal_code ?: $dash,
            __('member-profile.fields.country') => $profile->country ?: $dash,
            __('Present address') => $profile->present_address ?: $dash,
            __('Permanent address') => $profile->permanent_address ?: $dash,
            __('Emergency contact name') => $profile->emergency_contact_name ?: $dash,
            __('Emergency contact phone') => $profile->emergency_contact_phone ?: $dash,
            __('Identity document type') => $profile->identity_document_type ? __(str($profile->identity_document_type->value)->replace('_', ' ')->title()->toString()) : $dash,
            __('Identity document number') => $profile->identity_document_number ?: $dash,
        ] : [];
    @endphp

    @if (session('status'))
        <x-alert type="success" class="mb-6">{{ session('status') }}</x-alert>
    @endif

    <div class="mb-4">
        <a href="{{ route('admin.users.index') }}" class="text-sm font-medium text-black hover:text-orange-700">&larr; {{ __('Back to users') }}</a>
    </div>

    <div class="space-y-6 max-w-5xl">
        {{-- Summary + actions --}}
        <div class="bg-white rounded-xl border border-gray-200 p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
            <div class="flex items-center gap-4 min-w-0">
                <div class="h-14 w-14 shrink-0 rounded-full bg-orange-700 text-white flex items-center justify-center text-xl font-bold" aria-hidden="true">
                    {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <h2 class="text-lg font-bold text-black truncate">{{ $user->name }}</h2>
                    <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-black">
                        @if ($user->status)
                            <x-badge :color="$statusColor">{{ __(ucfirst($user->status->value)) }}</x-badge>
                        @endif
                        @foreach ($user->roles as $role)
                            <x-badge color="sand">{{ $role->name }}</x-badge>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap gap-3">
                @can('update', $user)
                    <a href="{{ route('admin.users.edit', $user) }}"
                       class="inline-flex items-center justify-center gap-2 px-5 py-2 rounded-full text-sm font-semibold text-white bg-orange-700 hover:bg-orange-800 shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500 focus-visible:ring-offset-2">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" />
                        </svg>
                        {{ __('Edit') }}
                    </a>
                @endcan

                @can('delete', $user)
                    @unless ($user->is(auth()->user()))
                        <x-danger-button type="button" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-delete-user')">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" />
                            </svg>
                            {{ __('Delete') }}
                        </x-danger-button>
                    @endunless
                @endcan
            </div>
        </div>

        {{-- Account details --}}
        <div class="bg-white rounded-xl border border-gray-200">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-base font-bold text-black">{{ __('Account details') }}</h3>
            </div>
            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-5 p-6 text-sm">
                @foreach ($account as $label => $value)
                    <div>
                        <dt class="font-semibold text-black">{{ $label }}</dt>
                        <dd class="mt-1 text-black break-words">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </div>

        {{-- Personal details --}}
        <div class="bg-white rounded-xl border border-gray-200">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-base font-bold text-black">{{ __('Personal details') }}</h3>
            </div>
            @if ($personal)
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-5 p-6 text-sm">
                    @foreach ($personal as $label => $value)
                        <div>
                            <dt class="font-semibold text-black">{{ $label }}</dt>
                            <dd class="mt-1 text-black break-words whitespace-pre-line">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            @else
                <p class="p-6 text-sm text-black">{{ __('No personal details have been added for this user.') }}</p>
            @endif
        </div>
    </div>

    @can('delete', $user)
        <x-confirmation-dialog
            name="confirm-delete-user"
            :title="__('Delete this user?')"
            :action="route('admin.users.destroy', $user)"
            method="delete"
            :confirmText="__('Delete')"
            :cancelText="__('Cancel')"
        >
            {{ __(':name will no longer be able to log in. Their donations and history are kept.', ['name' => $user->name]) }}
        </x-confirmation-dialog>
    @endcan
</x-admin-layout>

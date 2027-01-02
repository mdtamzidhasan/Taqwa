<x-admin-layout :title="__('Edit User')" :breadcrumbs="[[__('Users'), route('admin.users.index')], [$targetUser->name, route('admin.users.show', $targetUser)], [__('Edit')]]">
    @php $user = $targetUser; @endphp

    <x-admin.page-header :title="__('Edit User')" :description="__('admin.users.edit_description')" :back="route('admin.users.show', $user)" :backLabel="__('Back to user details')" />

    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <x-admin.card :title="__('Account details')" icon="profile">
            <div class="grid gap-5 md:grid-cols-2">
                <x-admin.input name="name" :label="__('Name')" :placeholder="__('Full name')" :value="old('name', $user->name)" required />
                <x-admin.input name="phone" :label="__('Phone number')" placeholder="01XXXXXXXXX" :value="old('phone', $user->phone)" required />
                <x-admin.input name="email" type="email" :label="__('Email (optional)')" placeholder="you@example.com" :value="old('email', $user->email)" />
                <x-admin.select name="status" :label="__('Status')" required>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $user->status?->value) === $status->value)>{{ __(ucfirst($status->value)) }}</option>
                    @endforeach
                </x-admin.select>
                <x-admin.select name="preferred_locale" :label="__('Preferred language')" required>
                    <option value="bn" @selected(old('preferred_locale', $user->preferred_locale) === 'bn')>{{ __('nav.bangla') }}</option>
                    <option value="en" @selected(old('preferred_locale', $user->preferred_locale) === 'en')>{{ __('nav.english') }}</option>
                </x-admin.select>
                <x-admin.member-type class="md:col-span-2" :selected="$user->member_type" :start="$user->isMonthlyDonor() ? $user->contributionStartMonth() : \App\Models\User::defaultContributionStart(now())" />
                @if ($user->is(auth()->user()))
                    <div class="md:col-span-2">
                        <x-admin.input name="current_password" type="password" :label="__('Current Password')" :hint="__('member-profile.confirm_contact_changes')" autocomplete="current-password" />
                    </div>
                @endif
            </div>
        </x-admin.card>

        <x-admin.member-profile-fields :profile="$user->memberProfile" />

        <x-admin.form-actions :cancel="route('admin.users.show', $user)">
            <x-admin.button type="submit" icon="check">{{ __('Save changes') }}</x-admin.button>
        </x-admin.form-actions>
    </form>
</x-admin-layout>

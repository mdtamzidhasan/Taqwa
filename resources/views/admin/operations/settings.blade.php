<x-admin-layout :title="__('Settings')" :breadcrumbs="[[__('Settings')]]">
    <x-admin.page-header :title="__('Settings')" :description="__('admin.settings.description')" />

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <x-admin.card :title="__('admin.settings.contact')" :description="__('admin.settings.contact_hint')" icon="phone">
            <div class="grid gap-5 md:grid-cols-2">
                <x-admin.input name="contact_email" icon="envelope" :label="__('Contact email')" :value="old('contact_email', $settings['contact_email'] ?? '')" required />
                <x-admin.input name="contact_phone" icon="phone" :label="__('Contact phone')" :value="old('contact_phone', $settings['contact_phone'] ?? '')" required />
                <x-admin.input name="contact_address" icon="map-pin" wrap="md:col-span-2" :label="__('Contact address')" :value="old('contact_address', $settings['contact_address'] ?? '')" required />
            </div>
        </x-admin.card>

        @foreach (['about' => 'info', 'privacy' => 'lock', 'terms' => 'scale', 'refunds' => 'refund'] as $slug => $icon)
            <x-admin.card :title="__('admin.settings.pages.'.$slug)" :description="__('admin.settings.page_hint')" :icon="$icon">
                <div class="grid gap-5 lg:grid-cols-2">
                    @foreach (['bn' => 'বাংলা', 'en' => 'English'] as $locale => $language)
                        <x-admin.textarea :id="'page_'.$slug.'_'.$locale" :name="'pages['.$slug.'][body_'.$locale.']'" :errorKey="'pages.'.$slug.'.body_'.$locale" rows="10" lang="{{ $locale }}"
                                          :label="$language" :value="old('pages.'.$slug.'.body_'.$locale, $pages->get($slug)?->{'body_'.$locale})" required />
                    @endforeach
                </div>
            </x-admin.card>
        @endforeach

        <x-admin.form-actions>
            <x-slot name="note">
                <x-admin.checkbox name="content_approved" :label="__('I have reviewed the organization details and public information for publication.')" :hint="__('admin.settings.save_note')" required />
            </x-slot>
            <x-admin.button type="submit" icon="check">{{ __('Save and publish information') }}</x-admin.button>
        </x-admin.form-actions>
    </form>
</x-admin-layout>

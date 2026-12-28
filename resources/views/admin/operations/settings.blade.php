<x-admin-layout><x-slot name="header">{{ __('Settings') }}</x-slot>
<form method="POST" action="{{ route('admin.settings.update') }}" class="p-6 space-y-6">@csrf @method('PUT')
@if(session('status'))<p>{{ session('status') }}</p>@endif
@foreach($errors->all() as $error)<p class="text-red-700">{{ $error }}</p>@endforeach
@foreach(['contact_email' => 'Contact email', 'contact_phone' => 'Contact phone', 'contact_address' => 'Contact address'] as $key => $label)<label class="block">{{ __($label) }}<x-text-input class="block w-full" :name="$key" :value="old($key, $settings[$key] ?? '')" required /></label>@endforeach
@foreach(['about' => 'About', 'privacy' => 'Privacy', 'terms' => 'Terms', 'refunds' => 'Refunds'] as $slug => $label)
<fieldset class="space-y-3 border p-4"><legend>{{ __($label) }}</legend>@foreach(['bn' => 'বাংলা', 'en' => 'English'] as $locale => $language)<label class="block">{{ $language }}<textarea class="block w-full" rows="7" name="pages[{{ $slug }}][body_{{ $locale }}]" required>{{ old('pages.'.$slug.'.body_'.$locale, $pages->get($slug)?->{'body_'.$locale}) }}</textarea></label>@endforeach</fieldset>
@endforeach<label class="block"><input type="checkbox" name="content_approved" value="1" required> {{ __('I have reviewed the organization details and public information for publication.') }}</label><x-primary-button>{{ __('Save and publish information') }}</x-primary-button></form></x-admin-layout>

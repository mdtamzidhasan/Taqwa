<x-public-layout
    :title="__('nav.contact')"
    :description="__('public.contact.description')"
>
    <div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <h1 class="text-3xl font-bold text-black">{{ __('nav.contact') }}</h1>
        <p class="mt-4 text-black">
            {{ __('public.contact.intro') }}
        </p>

        <address class="my-6 not-italic space-y-2">
            @foreach($contactDetails as $detail)@if(filled($detail))<p>{{ $detail }}</p>@endif @endforeach
        </address>

        @if (session('status') === 'contact-message-sent')
            <x-alert type="success" class="mt-6">
                {{ __('public.contact.sent') }}
            </x-alert>
        @endif

        @if ($errors->any())
            <x-alert type="error" class="mt-6">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form method="POST" action="{{ route('contact.store') }}" class="mt-8 space-y-6">
            @csrf

            <div class="absolute -left-[9999px]" aria-hidden="true">
                <label for="{{ $honeypotField }}">Website</label>
                <input type="text" id="{{ $honeypotField }}" name="{{ $honeypotField }}" tabindex="-1" autocomplete="off">
            </div>
            <input type="hidden" name="{{ $timestampField }}" value="{{ $renderedAtToken }}">

            <div>
                <x-input-label for="name" :value="__('public.contact.name')" />
                <x-text-input id="name" name="name" placeholder="{{ __('public.contact.name_placeholder') }}" class="mt-1 block w-full" :value="old('name')" required autofocus />
                <x-input-error :messages="$errors->get('name')" class="mt-2" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <div>
                    <x-input-label for="email" :value="__('public.contact.email')" />
                    <x-text-input id="email" type="email" placeholder="you@example.com" name="email" class="mt-1 block w-full" :value="old('email')" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div>
                    <x-input-label for="phone" :value="__('public.contact.phone_optional')" />
                    <x-text-input id="phone" name="phone" placeholder="01XXXXXXXXX" class="mt-1 block w-full" :value="old('phone')" />
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>
            </div>

            <div>
                <x-input-label for="subject" :value="__('public.contact.subject_optional')" />
                <x-text-input id="subject" name="subject" placeholder="{{ __('public.contact.subject_placeholder') }}" class="mt-1 block w-full" :value="old('subject')" />
            </div>

            <div>
                <x-input-label for="message" :value="__('public.contact.message')" />
                <x-textarea id="message" name="message" placeholder="{{ __('public.contact.message_placeholder') }}" class="mt-1 block w-full" required>{{ old('message') }}</x-textarea>
                <x-input-error :messages="$errors->get('message')" class="mt-2" />
            </div>

            <div>
                <x-button type="submit">{{ __('public.contact.send') }}</x-button>
            </div>
        </form>
    </div>
</x-public-layout>

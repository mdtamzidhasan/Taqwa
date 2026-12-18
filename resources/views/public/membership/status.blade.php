<x-public-layout>
    <div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <h1 class="text-2xl font-semibold text-black">{{ __('Check Application Status') }}</h1>
        <p class="mt-2 text-sm text-black">
            {{ __('Enter your application number and the phone number you applied with.') }}
        </p>

        <form method="POST" action="{{ route('membership.status.check') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <x-input-label for="application_number" :value="__('Application number')" />
                <x-text-input id="application_number" name="application_number" placeholder="APP-{{ now()->year }}-000001" class="mt-1 block w-full" :value="old('application_number')" required />
                <x-input-error :messages="$errors->get('application_number')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="phone" :value="__('Phone number')" />
                <x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="old('phone')" placeholder="01XXXXXXXXX" required />
                <x-input-error :messages="$errors->get('phone')" class="mt-2" />
            </div>

            <x-button type="submit">{{ __('Check Status') }}</x-button>
        </form>

        @isset($notFound)
            @if ($notFound)
                <x-alert type="warning" class="mt-6">
                    {{ __('No application was found matching that application number and phone number.') }}
                </x-alert>
            @endif
        @endisset

        @isset($result)
            @if ($result)
                @php
                    $statusColor = match ($result['status']->value) {
                        'approved' => 'green',
                        'rejected' => 'red',
                        default => 'yellow',
                    };
                @endphp

                <div class="mt-6 rounded-xl border border-gray-200 p-6">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-black">{{ $result['application_number'] }}</span>
                        <x-badge :color="$statusColor">{{ __(ucfirst(str_replace('_', ' ', $result['status']->value))) }}</x-badge>
                    </div>

                    <p class="mt-2 text-sm text-black">
                        {{ __('Submitted on :date', ['date' => $result['submitted_at']->format('d M, Y')]) }}
                    </p>

                    @if ($result['rejection_reason'])
                        <div class="mt-4 text-sm text-black">
                            <span class="font-medium">{{ __('Reason:') }}</span>
                            {{ $result['rejection_reason'] }}
                        </div>
                    @endif
                </div>
            @endif
        @endisset
    </div>
</x-public-layout>

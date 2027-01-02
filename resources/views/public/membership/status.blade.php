<x-public-layout>
    <x-public-heading width="max-w-xl" :title="__('Check Application Status')" :lead="__('Enter the phone number and date of birth you applied with.')" />
    <div class="max-w-xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-10 lg:pb-16">

        <form method="POST" action="{{ route('membership.status.check') }}" class="-mt-5 space-y-5">
            @csrf

            <div>
                <x-input-label for="phone" :value="__('Phone number')" />
                <x-text-input id="phone" name="phone" class="mt-1 block w-full" :value="old('phone', $searched['phone'] ?? '')" type="tel" autocomplete="tel" placeholder="01XXXXXXXXX" required />
                <x-input-error :messages="$errors->get('phone')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="date_of_birth" :value="__('Date of birth')" />
                <x-text-input id="date_of_birth" name="date_of_birth" type="date" max="{{ now()->toDateString() }}" autocomplete="bday" class="mt-1 block w-full" :value="old('date_of_birth', $searched['date_of_birth'] ?? '')" required />
                <x-input-error :messages="$errors->get('date_of_birth')" class="mt-2" />
            </div>

            <x-button type="submit" class="max-sm:w-full">{{ __('Check Status') }}</x-button>
        </form>

        @isset($notFound)
            @if ($notFound)
                <x-alert type="warning" class="mt-6">
                    {{ __('No application was found matching that phone number and date of birth.') }}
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

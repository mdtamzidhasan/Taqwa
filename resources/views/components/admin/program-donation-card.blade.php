@props(['programs', 'selected' => null])

{{-- Donate to a program from a signed-in account: donor details are not asked for. Guests use <x-program-donation-card>. --}}
<x-admin.card id="program-donation" :title="__('programs.donate')" icon="heart" {{ $attributes }}>
    @if ($programs->isEmpty())
        <p class="text-stone-600">{{ __('programs.none_accepting') }}</p>
    @else
        <form method="POST" action="{{ route('programs.donate') }}" class="space-y-5" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf
            <x-admin.select name="program_id" :label="__('programs.select')" required>
                <option value="">{{ __('programs.select') }}</option>
                @foreach ($programs as $choice)
                    <option value="{{ $choice->id }}" @selected((string) old('program_id', $selected) === (string) $choice->id)>{{ $choice->trans('title') }}</option>
                @endforeach
            </x-admin.select>
            <x-admin.input id="program_amount" name="amount" type="number" prefix="৳" min="1" step="0.01" :max="config('payments.max_amount')" :label="__('programs.amount')" :hint="__('programs.account_details')" :value="old('amount')" placeholder="500" required />
            <x-admin.button type="submit" icon="heart" class="w-full" x-bind:disabled="submitting">{{ __('nav.donate') }}</x-admin.button>
            <p class="text-xs text-stone-600">{{ __('programs.checkout_note') }}</p>
        </form>
    @endif
</x-admin.card>

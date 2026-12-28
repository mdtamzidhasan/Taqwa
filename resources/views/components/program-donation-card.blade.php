@props(['programs', 'selected' => null, 'honeypotField' => 'website', 'timestampField' => 'form_rendered_at', 'renderedAtToken' => null])
<section id="program-donation" class="rounded-2xl border-2 border-orange-500 bg-white p-5 sm:p-6">
    <h2 class="text-xl font-bold text-black">{{ __('programs.donate') }}</h2>

@if ($programs->isEmpty())
        <p class="mt-3 text-sm text-gray-700">{{ __('programs.none_accepting') }}</p>

@else

@if ($errors->any())<x-alert type="error" class="mt-4"><ul class="list-inside list-disc">
@foreach($errors->all() as $error)<li>{{ $error }}</li>
@endforeach</ul></x-alert>
@endif
        <form method="POST" action="{{ route('programs.donate') }}" class="mt-5 space-y-4" x-data="{ submitting: false }" @submit="submitting = true">

@csrf
            <div><x-input-label for="program_id" :value="__('programs.select')" /><x-select id="program_id" name="program_id" class="mt-1 block w-full" required>
                <option value="">{{ __('programs.select') }}</option>

@foreach($programs as $choice)<option value="{{ $choice->id }}" @selected((string) old('program_id', $selected) === (string) $choice->id)>{{ $choice->trans('title') }}</option>
@endforeach
            </x-select></div>

@guest
                <div><x-input-label for="program_donor_name" :value="__('programs.name')" /><x-text-input id="program_donor_name" name="donor_name" :value="old('donor_name')" class="mt-1 block w-full" autocomplete="name" maxlength="255" required /></div>
                <div><x-input-label for="program_donor_phone" :value="__('programs.phone')" /><x-text-input id="program_donor_phone" type="tel" name="donor_phone" :value="old('donor_phone')" class="mt-1 block w-full" autocomplete="tel" placeholder="01712345678" required /></div>
                <div class="absolute -left-[9999px]" aria-hidden="true"><label for="program_website">Website</label><input id="program_website" name="{{ $honeypotField }}" type="text" tabindex="-1" autocomplete="off"></div>
                <input type="hidden" name="{{ $timestampField }}" value="{{ $renderedAtToken }}">

@else
                <p class="text-sm text-gray-600">{{ __('programs.account_details') }}</p>

@endguest
            <div><x-input-label for="program_amount" :value="__('programs.amount')" /><x-text-input id="program_amount" name="amount" type="number" min="1" step="0.01" :max="config('payments.max_amount')" :value="old('amount')" class="mt-1 block w-full" placeholder="500" required /></div>
            <x-button type="submit" class="w-full justify-center" x-bind:disabled="submitting">{{ __('nav.donate') }}</x-button>
            <p class="text-xs leading-relaxed text-gray-600">{{ __('programs.checkout_note') }}</p>
        </form>

@endif
</section>

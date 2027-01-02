@props(['value'])

{{-- First month a member pays for. $value is any date in that month. --}}
@php
    $selectedMonth = (int) old('contribution_start_month', $value->month);
    $selectedYear = (int) old('contribution_start_year', $value->year);
@endphp

<fieldset {{ $attributes->merge(['class' => 'min-w-0']) }}>
    <legend class="text-sm font-semibold text-stone-900">{{ __('admin.users.contribution_start') }}</legend>
    <p class="mb-3 mt-1 text-xs text-stone-600">{{ __('admin.users.contribution_start_hint') }}</p>
    <div class="grid grid-cols-2 gap-3">
        <x-admin.select name="contribution_start_month" :label="__('Month')" required>
            @foreach (range(1, 12) as $month)
                <option value="{{ $month }}" @selected($selectedMonth === $month)>{{ \App\Support\LocalizedDate::format(\Carbon\CarbonImmutable::create(2027, $month, 1), pattern: 'F') }}</option>
            @endforeach
        </x-admin.select>
        <x-admin.select name="contribution_start_year" :label="__('Year')" required>
            @foreach (range(now()->year - 5, now()->year + 1) as $year)
                <option value="{{ $year }}" @selected($selectedYear === $year)>{{ \App\Support\LocalizedDate::format(\Carbon\CarbonImmutable::create($year, 1, 1), pattern: 'Y') }}</option>
            @endforeach
        </x-admin.select>
    </div>
</fieldset>

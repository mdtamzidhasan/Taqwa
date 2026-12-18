<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ __('Donation History') }}</h1>
    </x-slot>

    @php
        $hasFilters = collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty();
    @endphp

    {{-- Filters --}}
    <form method="GET" action="{{ route('admin.donations.index') }}" class="bg-white rounded-xl border border-gray-200 p-5 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div>
                <x-input-label for="name" :value="__('Name')" />
                <x-text-input id="name" name="name" class="mt-1 block w-full" :value="$filters['name'] ?? ''" placeholder="{{ __('Donor name') }}" />
            </div>
            <div>
                <x-input-label for="month" :value="__('Month')" />
                <x-text-input id="month" type="month" name="month" class="mt-1 block w-full" :value="$filters['month'] ?? ''" />
            </div>
            <div>
                <x-input-label for="min_amount" :value="__('Minimum amount (৳)')" />
                <x-text-input id="min_amount" placeholder="{{ __('e.g. 100') }}" type="number" min="0" step="1" name="min_amount" class="mt-1 block w-full" :value="$filters['min_amount'] ?? ''" />
            </div>
            <div>
                <x-input-label for="max_amount" :value="__('Maximum amount (৳)')" />
                <x-text-input id="max_amount" placeholder="{{ __('e.g. 5000') }}" type="number" min="0" step="1" name="max_amount" class="mt-1 block w-full" :value="$filters['max_amount'] ?? ''" />
            </div>
            <div>
                <x-input-label for="status" :value="__('Status')" />
                <x-select id="status" name="status" class="mt-1 block w-full">
                    <option value="">{{ __('All') }}</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ __(ucfirst($status->value)) }}</option>
                    @endforeach
                </x-select>
            </div>
        </div>

        @if ($errors->any())
            <x-alert type="error" class="mt-4">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </x-alert>
        @endif

        <div class="mt-4 flex items-center gap-4">
            <x-button type="submit">{{ __('Filter') }}</x-button>
            @if ($hasFilters)
                <a href="{{ route('admin.donations.index') }}" class="text-sm font-medium text-black hover:text-orange-700">{{ __('Clear filters') }}</a>
            @endif
        </div>
    </form>

    {{-- Totals for the current filter --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <div class="text-sm font-semibold text-black">{{ __('Donations found') }}</div>
            <div class="mt-1 text-2xl font-bold text-orange-700">{{ $totalCount }}</div>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-5">
            <div class="text-sm font-semibold text-black">{{ __('Total paid') }}</div>
            <div class="mt-1 text-2xl font-bold text-orange-700">৳{{ number_format((float) $totalPaid) }}</div>
        </div>
    </div>

    <div class="bg-white rounded-xl border border-gray-200">
        @if ($donations->isEmpty())
            <p class="p-6 text-sm text-black">{{ $hasFilters ? __('No donations match these filters.') : __('No donations yet.') }}</p>
        @else
            @include('donations.partials.table', ['donations' => $donations, 'showDonor' => true, 'detailRoute' => 'admin.donations.show'])
        @endif
    </div>

    <div class="mt-4">{{ $donations->links() }}</div>
</x-admin-layout>

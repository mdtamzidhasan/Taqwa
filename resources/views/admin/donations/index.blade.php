<x-admin-layout :title="__('Donation History')" :breadcrumbs="[[__('Donation History')]]">
    @php
        $hasFilters = collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty();
    @endphp

    <x-admin.page-header :title="__('Donation History')" :description="__('admin.donations.description')" />

    {{-- Totals for the current filter --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-admin.stat-card icon="history" :label="__('Donations found')" :value="$totalCount" />
        <x-admin.stat-card icon="donations" :label="__('Total paid')" :value="'৳'.number_format((float) $totalPaid)" />
    </div>

    <x-admin.filter-bar :action="route('admin.donations.index')" :active="$hasFilters">
        <x-admin.input name="name" icon="search" wrap="w-full sm:w-auto sm:flex-1 sm:basis-52" :label="__('Name')" :value="$filters['name'] ?? ''" :placeholder="__('Donor name')" />
        <x-admin.input name="month" type="month" wrap="w-full sm:w-44" :label="__('Month')" :value="$filters['month'] ?? ''" />
        <x-admin.input name="min_amount" type="number" min="0" step="1" wrap="w-full sm:w-40" :label="__('Minimum amount (৳)')" :value="$filters['min_amount'] ?? ''" :placeholder="__('e.g. 100')" />
        <x-admin.input name="max_amount" type="number" min="0" step="1" wrap="w-full sm:w-40" :label="__('Maximum amount (৳)')" :value="$filters['max_amount'] ?? ''" :placeholder="__('e.g. 5000')" />
        <x-admin.select name="status" wrap="w-full sm:w-40" :label="__('Status')">
            <option value="">{{ __('All') }}</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>{{ __(ucfirst($status->value)) }}</option>
            @endforeach
        </x-admin.select>
    </x-admin.filter-bar>

    <x-admin.card flush>
        @if ($donations->isEmpty())
            <x-admin.empty-state icon="donations" :title="$hasFilters ? __('No donations match these filters.') : __('No donations yet.')" />
        @else
            @include('admin.donations._table')
        @endif
    </x-admin.card>

    <x-admin.pagination :paginator="$donations" />
</x-admin-layout>

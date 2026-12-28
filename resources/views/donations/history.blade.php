<x-app-layout :title="__('Donation History')" :breadcrumbs="[[__('Donation History')]]">
    <x-admin.page-header :title="__('Donation History')" :description="__('member-area.donations.history_description')">
        <x-slot name="actions">
            <x-admin.button variant="secondary" icon="document" :href="route('dashboard.donations.statement')">{{ __('Yearly statement') }}</x-admin.button>
            <x-admin.button icon="heart" :href="route('dashboard.donate')">{{ __('nav.donate') }}</x-admin.button>
        </x-slot>
    </x-admin.page-header>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <x-admin.stat-card icon="donations" :label="__('Total donated')" :value="'৳'.number_format((float) $totalPaid)" />
        <x-admin.stat-card icon="check-circle" :label="__('Successful donations')" :value="$paidCount" />
    </div>

    <x-admin.card :title="__('All my donations')" icon="history" flush>
        @if ($donations->isEmpty())
            <x-admin.empty-state icon="heart" :title="__('You have not made any donations yet.')">
                <x-slot name="action"><x-admin.button icon="heart" :href="route('dashboard.donate')">{{ __('Make your first donation') }}</x-admin.button></x-slot>
            </x-admin.empty-state>
        @else
            @include('admin.donations._table', ['showDonor' => false, 'detailRoute' => 'dashboard.donations.show'])
        @endif
    </x-admin.card>

    <x-admin.pagination :paginator="$donations" />
</x-app-layout>

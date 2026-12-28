<x-admin-layout :title="__('Membership Applications')" :breadcrumbs="[[__('Membership Applications')]]">
    <x-admin.page-header :title="__('Membership Applications')" :description="__('admin.applications.description')" />

    <x-admin.filter-bar :action="route('admin.member-applications.index')" :active="request()->filled('search') || request()->filled('status')" :resetLabel="__('Reset')">
        <x-admin.input name="search" icon="search" wrap="w-full sm:w-auto sm:flex-1 sm:basis-64" :label="__('Search')" :value="request('search')" :placeholder="__('Application #, name, phone, email')" />
        <x-admin.select name="status" wrap="w-full sm:w-52" :label="__('Status')">
            <option value="">{{ __('All') }}</option>
            @foreach (\App\Enums\MemberApplicationStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ __(ucfirst(str_replace('_', ' ', $status->value))) }}</option>
            @endforeach
        </x-admin.select>
    </x-admin.filter-bar>

    <x-admin.card flush>
        @if ($applications->isEmpty())
            <x-admin.empty-state icon="applications" :title="__('No applications found')" :description="__('Try adjusting your filters.')" />
        @else
            <x-admin.table :caption="__('admin.applications.list')">
                <x-slot name="head">
                    <x-admin.th>{{ __('Application #') }}</x-admin.th>
                    <x-admin.th>{{ __('Name') }}</x-admin.th>
                    <x-admin.th>{{ __('Phone') }}</x-admin.th>
                    <x-admin.th>{{ __('Submitted') }}</x-admin.th>
                    <x-admin.th>{{ __('Status') }}</x-admin.th>
                    <x-admin.th align="right"><span class="sr-only">{{ __('admin.actions') }}</span></x-admin.th>
                </x-slot>
                @foreach ($applications as $application)
                    <tr role="row">
                        <x-admin.td primary class="font-semibold md:whitespace-nowrap">{{ $application->application_number }}</x-admin.td>
                        <x-admin.td :label="__('Name')">
                            <div class="flex items-center gap-2.5"><x-admin.avatar size="sm" :name="$application->full_name_en" class="hidden md:inline-flex" /><span class="font-medium">{{ $application->full_name_en }}</span></div>
                        </x-admin.td>
                        <x-admin.td :label="__('Phone')"><x-admin.contact-line icon="phone">{{ $application->phone }}</x-admin.contact-line></x-admin.td>
                        <x-admin.td :label="__('Submitted')" class="text-stone-600">{{ \App\Support\LocalizedDate::format($application->submitted_at, pattern: 'j M Y') }}</x-admin.td>
                        <x-admin.td :label="__('Status')"><x-admin.status :value="$application->status" /></x-admin.td>
                        <x-admin.td actions>
                            <x-admin.row-actions>
                                <x-admin.button variant="secondary" size="sm" icon="eye" :href="route('admin.member-applications.show', $application)">{{ __('View') }}<span class="sr-only">{{ $application->application_number }}</span></x-admin.button>
                            </x-admin.row-actions>
                        </x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>
        @endif
    </x-admin.card>

    <x-admin.pagination :paginator="$applications" />
</x-admin-layout>

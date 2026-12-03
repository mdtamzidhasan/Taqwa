<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-sand-900">{{ __('Membership Applications') }}</h1>
    </x-slot>

    <form method="GET" class="bg-white border border-sand-200 rounded-xl p-4 mb-6 grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="sm:col-span-2">
            <x-input-label for="search" :value="__('Search')" />
            <x-text-input id="search" name="search" class="mt-1 block w-full" :value="request('search')" placeholder="{{ __('Application #, name, phone, email') }}" />
        </div>

        <div>
            <x-input-label for="status" :value="__('Status')" />
            <x-select id="status" name="status" class="mt-1 block w-full">
                <option value="">{{ __('All') }}</option>
                @foreach (\App\Enums\MemberApplicationStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                        {{ ucfirst(str_replace('_', ' ', $status->value)) }}
                    </option>
                @endforeach
            </x-select>
        </div>

        <div class="flex items-end gap-2">
            <x-button type="submit" variant="secondary">{{ __('Filter') }}</x-button>
            <a href="{{ route('admin.member-applications.index') }}" class="text-sm text-sand-500 hover:text-sand-700">{{ __('Reset') }}</a>
        </div>
    </form>

    @if ($applications->isEmpty())
        <x-empty-state :title="__('No applications found')" :description="__('Try adjusting your filters.')" />
    @else
        <div class="bg-white border border-sand-200 rounded-xl overflow-hidden">
            <table class="min-w-full divide-y divide-sand-200 text-sm">
                <thead class="bg-sand-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Application #') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Name') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Phone') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Submitted') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Status') }}</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sand-100">
                    @foreach ($applications as $application)
                        @php
                            $statusColor = match ($application->status->value) {
                                'approved' => 'green',
                                'rejected' => 'red',
                                'under_review' => 'yellow',
                                default => 'sand',
                            };
                        @endphp
                        <tr>
                            <td class="px-4 py-3 font-medium text-sand-900">{{ $application->application_number }}</td>
                            <td class="px-4 py-3 text-sand-700">{{ $application->full_name_en }}</td>
                            <td class="px-4 py-3 text-sand-700">{{ $application->phone }}</td>
                            <td class="px-4 py-3 text-sand-500">{{ $application->submitted_at->format('d M, Y') }}</td>
                            <td class="px-4 py-3">
                                <x-badge :color="$statusColor">{{ ucfirst(str_replace('_', ' ', $application->status->value)) }}</x-badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.member-applications.show', $application) }}" class="text-primary-700 hover:text-primary-800 font-medium">
                                    {{ __('View') }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $applications->links() }}
        </div>
    @endif
</x-admin-layout>

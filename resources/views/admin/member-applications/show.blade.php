<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-sand-900">{{ $application->application_number }}</h1>
    </x-slot>

    @if (session('status'))
        <x-alert type="success" class="mb-6">{{ session('status') }}</x-alert>
    @endif

    @if ($errors->any())
        <x-alert type="error" class="mb-6">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white border border-sand-200 rounded-xl p-6">
                <h2 class="font-semibold text-sand-900">{{ __('Applicant Details') }}</h2>

                <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-sand-500">{{ __('Full name') }}</dt>
                        <dd class="text-sand-900">{{ $application->full_name_en }}</dd>
                    </div>
                    <div>
                        <dt class="text-sand-500">{{ __('Phone') }}</dt>
                        <dd class="text-sand-900">{{ $application->phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-sand-500">{{ __('Email') }}</dt>
                        <dd class="text-sand-900">{{ $application->email ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sand-500">{{ __('Date of birth') }}</dt>
                        <dd class="text-sand-900">{{ $application->date_of_birth->format('d M, Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-sand-500">{{ __('Gender') }}</dt>
                        <dd class="text-sand-900">{{ $application->gender?->value ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sand-500">{{ __('Occupation') }}</dt>
                        <dd class="text-sand-900">{{ $application->occupation }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-sand-500">{{ __('Present address') }}</dt>
                        <dd class="text-sand-900">{{ $application->present_address }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-sand-500">{{ __('Permanent address') }}</dt>
                        <dd class="text-sand-900">{{ $application->permanent_address }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-sand-500">{{ __('Reason for joining') }}</dt>
                        <dd class="text-sand-900">{{ $application->reason_for_joining }}</dd>
                    </div>
                    @if ($application->emergency_contact_name)
                        <div>
                            <dt class="text-sand-500">{{ __('Emergency contact') }}</dt>
                            <dd class="text-sand-900">{{ $application->emergency_contact_name }} ({{ $application->emergency_contact_phone }})</dd>
                        </div>
                    @endif
                    @if ($application->preferred_contribution_amount)
                        <div>
                            <dt class="text-sand-500">{{ __('Preferred contribution') }}</dt>
                            <dd class="text-sand-900">{{ $application->preferred_contribution_amount }} BDT</dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="bg-white border border-sand-200 rounded-xl p-6">
                <h2 class="font-semibold text-sand-900">{{ __('Review Log') }}</h2>

                <ul class="mt-4 space-y-3">
                    @forelse ($application->reviewLogs as $log)
                        <li class="text-sm border-l-2 border-sand-200 pl-3">
                            <div class="text-sand-900 font-medium">
                                {{ ucfirst(str_replace('_', ' ', $log->action->value)) }}
                                <span class="text-sand-500 font-normal">— {{ $log->reviewedBy?->name }}</span>
                            </div>
                            @if ($log->note)
                                <p class="text-sand-600 mt-1">{{ $log->note }}</p>
                            @endif
                            <div class="text-xs text-sand-400 mt-1">{{ $log->created_at->format('d M, Y H:i') }}</div>
                        </li>
                    @empty
                        <li class="text-sm text-sand-500">{{ __('No review activity yet.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-white border border-sand-200 rounded-xl p-6">
                <h2 class="font-semibold text-sand-900">{{ __('Status') }}</h2>
                <x-badge class="mt-2" :color="match ($application->status->value) { 'approved' => 'green', 'rejected' => 'red', 'under_review' => 'yellow', default => 'sand' }">
                    {{ ucfirst(str_replace('_', ' ', $application->status->value)) }}
                </x-badge>

                @can('approve', $application)
                    <div class="mt-4 space-y-2">
                        <form method="POST" action="{{ route('admin.member-applications.approve', $application) }}">
                            @csrf
                            <x-button type="submit" class="w-full">{{ __('Approve') }}</x-button>
                        </form>

                        <x-button type="button" variant="danger" class="w-full" x-data @click="$dispatch('open-modal', 'reject-application')">
                            {{ __('Reject') }}
                        </x-button>
                    </div>
                @endcan
            </div>

            @can('review', $application)
                <div class="bg-white border border-sand-200 rounded-xl p-6">
                    <h2 class="font-semibold text-sand-900">{{ __('Add Internal Note') }}</h2>
                    <form method="POST" action="{{ route('admin.member-applications.notes.store', $application) }}" class="mt-3 space-y-3">
                        @csrf
                        <x-textarea name="note" class="block w-full" rows="3" required></x-textarea>
                        <x-input-error :messages="$errors->get('note')" />
                        <x-button type="submit" variant="secondary">{{ __('Add Note') }}</x-button>
                    </form>
                </div>
            @endcan
        </div>
    </div>

    <x-modal name="reject-application" maxWidth="md">
        <form method="POST" action="{{ route('admin.member-applications.reject', $application) }}" class="p-6">
            @csrf
            <h2 class="text-lg font-semibold text-sand-900">{{ __('Reject Application') }}</h2>
            <p class="mt-1 text-sm text-sand-600">{{ __('A reason is required and will be visible to the applicant.') }}</p>

            <div class="mt-4">
                <x-textarea name="rejection_reason" class="block w-full" rows="4" required></x-textarea>
                <x-input-error :messages="$errors->get('rejection_reason')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                <x-button type="submit" variant="danger">{{ __('Reject Application') }}</x-button>
            </div>
        </form>
    </x-modal>
</x-admin-layout>

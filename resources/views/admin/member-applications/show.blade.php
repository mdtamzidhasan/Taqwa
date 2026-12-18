<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-black">{{ $application->application_number }}</h1>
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
            <div class="bg-white border border-gray-200 rounded-xl p-6">
                <h2 class="font-semibold text-black">{{ __('Applicant Details') }}</h2>

                <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-black">{{ __('Full name') }}</dt>
                        <dd class="text-black">{{ $application->full_name_en }}</dd>
                    </div>
                    <div>
                        <dt class="text-black">{{ __('Phone') }}</dt>
                        <dd class="text-black">{{ $application->phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-black">{{ __('Email') }}</dt>
                        <dd class="text-black">{{ $application->email ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-black">{{ __('Date of birth') }}</dt>
                        <dd class="text-black">{{ $application->date_of_birth->format('d M, Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-black">{{ __('Gender') }}</dt>
                        <dd class="text-black">{{ $application->gender?->value ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-black">{{ __('Occupation') }}</dt>
                        <dd class="text-black">{{ $application->occupation }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-black">{{ __('Present address') }}</dt>
                        <dd class="text-black">{{ $application->present_address }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-black">{{ __('Permanent address') }}</dt>
                        <dd class="text-black">{{ $application->permanent_address }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-black">{{ __('Reason for joining') }}</dt>
                        <dd class="text-black">{{ $application->reason_for_joining }}</dd>
                    </div>
                    @if ($application->emergency_contact_name)
                        <div>
                            <dt class="text-black">{{ __('Emergency contact') }}</dt>
                            <dd class="text-black">{{ $application->emergency_contact_name }} ({{ $application->emergency_contact_phone }})</dd>
                        </div>
                    @endif
                    @if ($application->preferred_contribution_amount)
                        <div>
                            <dt class="text-black">{{ __('Preferred contribution') }}</dt>
                            <dd class="text-black">{{ $application->preferred_contribution_amount }} BDT</dd>
                        </div>
                    @endif
                </dl>
            </div>

            <div class="bg-white border border-gray-200 rounded-xl p-6">
                <h2 class="font-semibold text-black">{{ __('Review Log') }}</h2>

                <ul class="mt-4 space-y-3">
                    @forelse ($application->reviewLogs as $log)
                        <li class="text-sm border-l-2 border-gray-200 pl-3">
                            <div class="text-black font-medium">
                                {{ __(ucfirst(str_replace('_', ' ', $log->action->value))) }}
                                <span class="text-black font-normal">— {{ $log->reviewedBy?->name }}</span>
                            </div>
                            @if ($log->note)
                                <p class="text-black mt-1">{{ $log->note }}</p>
                            @endif
                            <div class="text-xs text-black mt-1">{{ $log->created_at->format('d M, Y H:i') }}</div>
                        </li>
                    @empty
                        <li class="text-sm text-black">{{ __('No review activity yet.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-white border border-gray-200 rounded-xl p-6">
                <h2 class="font-semibold text-black">{{ __('Status') }}</h2>
                <x-badge class="mt-2" :color="match ($application->status->value) { 'approved' => 'green', 'rejected' => 'red', 'under_review' => 'yellow', default => 'sand' }">
                    {{ __(ucfirst(str_replace('_', ' ', $application->status->value))) }}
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
                <div class="bg-white border border-gray-200 rounded-xl p-6">
                    <h2 class="font-semibold text-black">{{ __('Add Internal Note') }}</h2>
                    <form method="POST" action="{{ route('admin.member-applications.notes.store', $application) }}" class="mt-3 space-y-3">
                        @csrf
                        <x-textarea name="note" placeholder="{{ __('A note only admins can see') }}" class="block w-full" rows="3" required></x-textarea>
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
            <h2 class="text-lg font-semibold text-black">{{ __('Reject Application') }}</h2>
            <p class="mt-1 text-sm text-black">{{ __('A reason is required and will be visible to the applicant.') }}</p>

            <div class="mt-4">
                <x-textarea name="rejection_reason" placeholder="{{ __('Explain why the application is rejected') }}" class="block w-full" rows="4" required></x-textarea>
                <x-input-error :messages="$errors->get('rejection_reason')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                <x-button type="submit" variant="danger">{{ __('Reject Application') }}</x-button>
            </div>
        </form>
    </x-modal>
</x-admin-layout>

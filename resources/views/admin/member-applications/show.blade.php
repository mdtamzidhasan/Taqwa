<x-admin-layout :title="$application->application_number" :breadcrumbs="[[__('Membership Applications'), route('admin.member-applications.index')], [$application->application_number]]">
    @php
        $date = fn ($value) => \App\Support\LocalizedDate::format($value, pattern: 'j M Y');

        // Older applications have more answers than the current short form.
        $personal = array_filter([
            __('Full name') => $application->full_name_en,
            __('Date of birth') => $date($application->date_of_birth),
            __('Gender') => $application->gender ? __(ucfirst($application->gender->value)) : '—',
            __('Occupation') => $application->occupation,
        ]);
        $contact = array_filter([
            __('Phone') => $application->phone,
            __('Email') => $application->email,
            __('Present address') => $application->present_address,
            __('Permanent address') => $application->permanent_address,
        ]);
        if ($application->emergency_contact_name) {
            $contact[__('Emergency contact')] = "{$application->emergency_contact_name} ({$application->emergency_contact_phone})";
        }
        $motivation = array_filter([__('Reason for joining') => $application->reason_for_joining]);
        if ($application->preferred_contribution_amount) {
            $motivation[__('Preferred contribution')] = $application->preferred_contribution_amount.' BDT';
        }

        $logStyles = [
            'approved' => ['check-circle', 'green'],
            'rejected' => ['x-circle', 'red'],
            'under_review' => ['clock', 'amber'],
            'note' => ['chat', 'grey'],
        ];
    @endphp

    <x-admin.page-header :title="$application->full_name_en" :back="route('admin.member-applications.index')" :backLabel="__('Membership Applications')">
        <x-slot name="media"><x-admin.avatar size="lg" :name="$application->full_name_en" class="hidden sm:inline-flex" /></x-slot>
        <x-slot name="meta">
            <x-admin.status :value="$application->status" />
            <span>{{ $application->application_number }}</span>
            <x-admin.contact-line icon="calendar">{{ __('Submitted') }} {{ $date($application->submitted_at) }}</x-admin.contact-line>
        </x-slot>
    </x-admin.page-header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-6 lg:col-span-2">
            <x-admin.card :title="__('admin.applications.personal')" icon="identification"><x-admin.details :items="$personal" /></x-admin.card>
            <x-admin.card :title="__('admin.applications.contact')" icon="phone"><x-admin.details :items="$contact" /></x-admin.card>
            @if ($motivation)<x-admin.card :title="__('admin.applications.motivation')" icon="heart"><x-admin.details :items="$motivation" :columns="1" /></x-admin.card>@endif

            <x-admin.card :title="__('Review Log')" icon="history">
                <x-admin.timeline :empty="__('No review activity yet.')">
                    @foreach ($application->reviewLogs as $log)
                        @php [$icon, $tone] = $logStyles[$log->action->value] ?? ['clock', 'grey']; @endphp
                        <x-admin.timeline-item :icon="$icon" :tone="$tone" :title="__(ucfirst(str_replace('_', ' ', $log->action->value)))" :by="$log->reviewedBy?->name" :time="$log->created_at">
                            @if ($log->note)<p class="mt-0.5 whitespace-pre-line break-words text-stone-700">{{ $log->note }}</p>@endif
                        </x-admin.timeline-item>
                    @endforeach
                </x-admin.timeline>
            </x-admin.card>
        </div>

        <div class="min-w-0 space-y-6">
            <x-admin.card :title="__('admin.applications.decision')" icon="scale">
                <x-admin.status :value="$application->status" />
                @can('approve', $application)
                    <p class="mt-3 text-sm text-stone-600">{{ __('admin.applications.decision_hint') }}</p>
                    <div class="mt-4 space-y-2">
                        <form method="POST" action="{{ route('admin.member-applications.approve', $application) }}" class="space-y-4">
                            @csrf
                            <x-admin.member-type :selected="$application->suggestedMemberType()" :start="\App\Models\User::defaultContributionStart(now())" />
                            <x-admin.button type="submit" icon="check" class="w-full">{{ __('Approve') }}</x-admin.button>
                        </form>
                        <x-admin.button variant="danger-outline" icon="close" class="w-full" x-data @click="$dispatch('open-modal', 'reject-application')">{{ __('Reject') }}</x-admin.button>
                    </div>
                @elseif (in_array($application->status->value, ['approved', 'rejected'], true))
                    <p class="mt-3 text-sm text-stone-600">{{ __('admin.applications.decided') }}</p>
                @endcan
            </x-admin.card>

            @can('review', $application)
                <x-admin.card :title="__('Add Internal Note')" icon="chat">
                    <form method="POST" action="{{ route('admin.member-applications.notes.store', $application) }}" class="space-y-3">
                        @csrf
                        <x-admin.textarea name="note" rows="3" :label="__('admin.applications.note_label')" :hint="__('A note only admins can see')" :value="old('note')" required />
                        <x-admin.button type="submit" variant="secondary" icon="plus">{{ __('Add Note') }}</x-admin.button>
                    </form>
                </x-admin.card>
            @endcan
        </div>
    </div>

    <x-admin.modal name="reject-application" :title="__('Reject Application')" :description="__('A reason is required and will be visible to the applicant.')" :show="$errors->has('rejection_reason')">
        <form method="POST" action="{{ route('admin.member-applications.reject', $application) }}" class="mt-4">
            @csrf
            <x-admin.textarea name="rejection_reason" rows="4" :label="__('admin.applications.reason_label')" :placeholder="__('Explain why the application is rejected')" :value="old('rejection_reason')" required />
            <div class="mt-5 flex flex-wrap justify-end gap-2">
                <x-admin.button variant="secondary" @click="$dispatch('close-modal', 'reject-application')">{{ __('Cancel') }}</x-admin.button>
                <x-admin.button type="submit" variant="danger">{{ __('Reject Application') }}</x-admin.button>
            </div>
        </form>
    </x-admin.modal>
</x-admin-layout>

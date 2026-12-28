<x-admin-layout :title="__('Audit Log')" :breadcrumbs="[[__('Audit Log')]]">
    <x-admin.page-header :title="__('Audit Log')" :description="__('admin.audit.description')" />

    <x-admin.card flush>
        @if ($logs->isEmpty())
            <x-admin.empty-state icon="audit" :title="__('admin.audit.empty')" />
        @else
            <x-admin.table :caption="__('admin.audit.list')">
                <x-slot name="head">
                    <x-admin.th>{{ __('Time') }}</x-admin.th>
                    <x-admin.th>{{ __('User') }}</x-admin.th>
                    <x-admin.th>{{ __('Action') }}</x-admin.th>
                    <x-admin.th>{{ __('Record') }}</x-admin.th>
                </x-slot>
                @foreach ($logs as $log)
                    @php
                        $record = class_basename($log->auditable_type ?? '');
                        $recordKey = 'admin.audit.records.'.$record;
                    @endphp
                    <tr role="row">
                        <x-admin.td :label="__('Time')">
                            <time datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $log->created_at->format('Y-m-d H:i:s') }}" class="md:whitespace-nowrap">
                                <span class="block font-medium">{{ \App\Support\LocalizedDate::format($log->created_at, pattern: 'j M Y') }}</span>
                                <span class="block text-xs text-stone-600">{{ \App\Support\LocalizedDate::format($log->created_at, pattern: 'g:i:s A') }}</span>
                            </time>
                        </x-admin.td>
                        <x-admin.td :label="__('User')">
                            <div class="flex items-center justify-end gap-2.5 md:justify-start"><x-admin.avatar size="sm" :name="$log->user?->name" /><span class="font-medium">{{ $log->user?->name ?? '—' }}</span></div>
                        </x-admin.td>
                        <x-admin.td :label="__('Action')"><x-admin.audit-action :action="$log->action" /></x-admin.td>
                        <x-admin.td :label="__('Record')">
                            @if ($record)<span>{{ \Illuminate\Support\Facades\Lang::has($recordKey) ? __($recordKey) : \Illuminate\Support\Str::headline($record) }} <span class="text-stone-600">#{{ $log->auditable_id }}</span></span>@else—@endif
                        </x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>
        @endif
    </x-admin.card>

    <x-admin.pagination :paginator="$logs" />
</x-admin-layout>

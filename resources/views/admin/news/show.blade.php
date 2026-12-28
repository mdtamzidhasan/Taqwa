<x-admin-layout :title="$newsPost->title_en" :breadcrumbs="[[__('nav.news'), route('admin.news.index')], [$newsPost->title_en]]">
    @php
        $date = fn ($value) => $value ? \App\Support\LocalizedDate::format($value, pattern: 'j M Y') : '—';
        $details = [
            __('Bangla title') => $newsPost->title_bn,
            __('Category') => $newsPost->newsCategory?->name_en,
            __('Author') => $newsPost->author_name,
            __('Source') => $newsPost->source,
            __('Event date') => $date($newsPost->event_date),
            __('Created by') => $newsPost->createdBy?->name,
        ];
        $logStyles = [
            'submitted' => ['send', 'amber'],
            'approved' => ['check-circle', 'green'],
            'published' => ['check-circle', 'green'],
            'rejected' => ['x-circle', 'red'],
            'archived' => ['archive', 'grey'],
        ];
        $user = auth()->user();
        $hasActions = collect(['submit', 'approve', 'publish', 'archive'])->contains(fn ($ability) => $user->can($ability, $newsPost));
    @endphp

    <x-admin.page-header :title="$newsPost->title_en" :back="route('admin.news.index')" :backLabel="__('nav.news')">
        <x-slot name="meta">
            <x-admin.status :value="$newsPost->status" />
            @if ($newsPost->is_featured)<x-admin.badge icon="star">{{ __('Featured') }}</x-admin.badge>@endif
            <x-admin.contact-line icon="link">{{ $newsPost->slug }}</x-admin.contact-line>
        </x-slot>
        <x-slot name="actions">
            <x-admin.button variant="secondary" icon="external" :href="route('admin.news.preview', $newsPost)" target="_blank" title="{{ __('Preview as visitors will see it') }}">{{ __('admin.news.preview') }}</x-admin.button>
            @can('update', $newsPost)
                <x-admin.button variant="secondary" icon="edit" :href="route('admin.news.edit', $newsPost)">{{ __('Edit') }}</x-admin.button>
            @endcan
        </x-slot>
    </x-admin.page-header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <div class="min-w-0 space-y-6 lg:col-span-2">
            <x-admin.card :title="__('Story Details')" icon="news">
                @if ($newsPost->featured_image)
                    <img src="{{ asset('storage/'.$newsPost->featured_image) }}" alt="{{ __('admin.news.featured_image') }}" class="mb-5 max-h-72 w-full rounded border border-stone-200 object-cover">
                @endif
                <x-admin.details :items="$details" />
                @if ($newsPost->excerpt_en)
                    <x-admin.details class="mt-4" :columns="1" :items="[__('Excerpt') => $newsPost->excerpt_en]" />
                @endif
            </x-admin.card>

            <x-admin.card :title="__('Review History')" icon="history">
                <x-admin.timeline :empty="__('No review activity yet.')">
                    @foreach ($newsPost->reviewLogs as $log)
                        @php [$icon, $tone] = $logStyles[$log->action->value] ?? ['clock', 'grey']; @endphp
                        <x-admin.timeline-item :icon="$icon" :tone="$tone" :title="__(ucfirst(str_replace('_', ' ', $log->action->value)))" :by="$log->reviewedBy?->name" :time="$log->created_at">
                            @if ($log->note)<p class="mt-0.5 whitespace-pre-line break-words text-stone-700">{{ $log->note }}</p>@endif
                        </x-admin.timeline-item>
                    @endforeach
                </x-admin.timeline>
            </x-admin.card>

            <x-admin.card :title="__('Audit History')" icon="audit">
                <ol class="space-y-4">
                    @forelse ($auditLogs as $log)
                        <li>
                            <x-admin.audit-action :action="$log->action" />
                            <div class="mt-1 text-xs text-stone-600">{{ $log->user?->name ?? __('System') }} · {{ \App\Support\LocalizedDate::format($log->created_at, pattern: 'j M Y, g:i A') }}</div>
                        </li>
                    @empty
                        <li class="text-stone-600">{{ __('No audit activity yet.') }}</li>
                    @endforelse
                </ol>
            </x-admin.card>
        </div>

        <div class="min-w-0 space-y-6">
            <x-admin.card :title="__('admin.news.publishing')" icon="send">
                <x-admin.status :value="$newsPost->status" />

                @if ($newsPost->status->value === 'rejected' && $newsPost->rejection_reason)
                    <p class="mt-3 whitespace-pre-line break-words rounded border border-red-700/25 bg-red-50 px-3 py-2 text-sm">{{ $newsPost->rejection_reason }}</p>
                @endif

                <div class="mt-4 space-y-2">
                    @can('submit', $newsPost)
                        <form method="POST" action="{{ route('admin.news.submit', $newsPost) }}">
                            @csrf
                            <x-admin.button type="submit" icon="send" class="w-full">{{ __('Submit for Review') }}</x-admin.button>
                        </form>
                    @endcan

                    @can('approve', $newsPost)
                        <form method="POST" action="{{ route('admin.news.approve', $newsPost) }}">
                            @csrf
                            <x-admin.button type="submit" icon="check" class="w-full">{{ __('Approve & Publish') }}</x-admin.button>
                        </form>
                        <x-admin.button variant="danger-outline" icon="close" class="w-full" x-data @click="$dispatch('open-modal', 'reject-news-post')">{{ __('Reject') }}</x-admin.button>
                    @endcan

                    @can('publish', $newsPost)
                        <form method="POST" action="{{ route('admin.news.publish', $newsPost) }}">
                            @csrf
                            <x-admin.button type="submit" :variant="$user->can('submit', $newsPost) ? 'secondary' : 'primary'" icon="globe" class="w-full">{{ __('Publish') }}</x-admin.button>
                        </form>
                    @endcan

                    @can('archive', $newsPost)
                        <form method="POST" action="{{ route('admin.news.archive', $newsPost) }}"
                              data-confirm="{{ __('admin.news.archive_confirm') }}" data-confirm-title="{{ __('admin.news.archive_title') }}" data-confirm-button="{{ __('Archive') }}">
                            @csrf
                            <x-admin.button type="submit" variant="danger-outline" icon="archive" class="w-full">{{ __('Archive') }}</x-admin.button>
                        </form>
                    @endcan

                    @unless ($hasActions)<p class="text-sm text-stone-600">{{ __('admin.news.no_actions') }}</p>@endunless
                </div>
            </x-admin.card>

            <x-admin.card :title="__('Timeline')" icon="calendar">
                <dl class="space-y-3 text-sm">
                    @foreach ([__('Submitted') => $newsPost->submitted_at, __('Reviewed') => $newsPost->reviewed_at, __('Published') => $newsPost->published_at] as $label => $value)
                        <div class="flex justify-between gap-4"><dt class="text-stone-600">{{ $label }}</dt><dd class="font-medium">{{ $date($value) }}</dd></div>
                    @endforeach
                </dl>
            </x-admin.card>
        </div>
    </div>

    <x-admin.modal name="reject-news-post" :title="__('Reject Story')" :description="__('A reason is required so the author knows what to fix.')" :show="$errors->has('rejection_reason')">
        <form method="POST" action="{{ route('admin.news.reject', $newsPost) }}" class="mt-4">
            @csrf
            <x-admin.textarea name="rejection_reason" rows="4" :label="__('admin.news.reason_label')" :placeholder="__('Explain what needs to be fixed')" :value="old('rejection_reason')" required />
            <div class="mt-5 flex flex-wrap justify-end gap-2">
                <x-admin.button variant="secondary" @click="$dispatch('close-modal', 'reject-news-post')">{{ __('Cancel') }}</x-admin.button>
                <x-admin.button type="submit" variant="danger">{{ __('Reject Story') }}</x-admin.button>
            </div>
        </form>
    </x-admin.modal>
</x-admin-layout>

<x-admin-layout>
    <x-slot name="header">
        <h1 class="text-lg font-semibold text-sand-900">{{ $newsPost->title_en }}</h1>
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
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 class="font-semibold text-sand-900">{{ __('Story Details') }}</h2>
                        <p class="text-sm text-sand-500 mt-1">{{ $newsPost->slug }}</p>
                    </div>
                    @can('update', $newsPost)
                        <a href="{{ route('admin.news.edit', $newsPost) }}" class="text-sm font-medium text-primary-700 hover:text-primary-800 shrink-0">
                            {{ __('Edit') }}
                        </a>
                    @endcan
                </div>

                @if ($newsPost->featured_image)
                    <img src="{{ asset('storage/'.$newsPost->featured_image) }}" alt="" class="mt-4 h-40 rounded-lg object-cover">
                @endif

                <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-sand-500">{{ __('Bangla title') }}</dt>
                        <dd class="text-sand-900">{{ $newsPost->title_bn }}</dd>
                    </div>
                    <div>
                        <dt class="text-sand-500">{{ __('Category') }}</dt>
                        <dd class="text-sand-900">{{ $newsPost->newsCategory?->name_en ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sand-500">{{ __('Author') }}</dt>
                        <dd class="text-sand-900">{{ $newsPost->author_name ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sand-500">{{ __('Source') }}</dt>
                        <dd class="text-sand-900">{{ $newsPost->source ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sand-500">{{ __('Event date') }}</dt>
                        <dd class="text-sand-900">{{ $newsPost->event_date?->format('d M, Y') ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sand-500">{{ __('Created by') }}</dt>
                        <dd class="text-sand-900">{{ $newsPost->createdBy?->name ?? '—' }}</dd>
                    </div>
                </dl>

                @if ($newsPost->excerpt_en)
                    <div class="mt-4 text-sm">
                        <dt class="text-sand-500">{{ __('Excerpt') }}</dt>
                        <dd class="text-sand-700 mt-1">{{ $newsPost->excerpt_en }}</dd>
                    </div>
                @endif

                <div class="mt-4">
                    <a href="{{ route('admin.news.preview', $newsPost) }}" target="_blank" class="text-sm font-medium text-primary-700 hover:text-primary-800">
                        {{ __('Preview as visitors will see it') }} &rarr;
                    </a>
                </div>
            </div>

            <div class="bg-white border border-sand-200 rounded-xl p-6">
                <h2 class="font-semibold text-sand-900">{{ __('Review History') }}</h2>

                <ul class="mt-4 space-y-3">
                    @forelse ($newsPost->reviewLogs as $log)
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

            <div class="bg-white border border-sand-200 rounded-xl p-6">
                <h2 class="font-semibold text-sand-900">{{ __('Audit History') }}</h2>

                <ul class="mt-4 space-y-3">
                    @forelse ($auditLogs as $log)
                        <li class="text-sm border-l-2 border-sand-200 pl-3">
                            <div class="text-sand-900 font-medium">
                                {{ $log->action }}
                                <span class="text-sand-500 font-normal">— {{ $log->user?->name ?? __('System') }}</span>
                            </div>
                            <div class="text-xs text-sand-400 mt-1">{{ $log->created_at->format('d M, Y H:i') }}</div>
                        </li>
                    @empty
                        <li class="text-sm text-sand-500">{{ __('No audit activity yet.') }}</li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-white border border-sand-200 rounded-xl p-6">
                <h2 class="font-semibold text-sand-900">{{ __('Status') }}</h2>
                <x-badge class="mt-2" :color="match ($newsPost->status->value) { 'published' => 'green', 'rejected' => 'red', 'pending_review' => 'yellow', 'archived' => 'gray', default => 'sand' }">
                    {{ ucfirst(str_replace('_', ' ', $newsPost->status->value)) }}
                </x-badge>

                @if ($newsPost->status->value === 'rejected' && $newsPost->rejection_reason)
                    <p class="mt-2 text-sm text-sand-600">{{ $newsPost->rejection_reason }}</p>
                @endif

                <div class="mt-4 space-y-2">
                    @can('submit', $newsPost)
                        <form method="POST" action="{{ route('admin.news.submit', $newsPost) }}">
                            @csrf
                            <x-button type="submit" class="w-full">{{ __('Submit for Review') }}</x-button>
                        </form>
                    @endcan

                    @can('approve', $newsPost)
                        <form method="POST" action="{{ route('admin.news.approve', $newsPost) }}">
                            @csrf
                            <x-button type="submit" class="w-full">{{ __('Approve & Publish') }}</x-button>
                        </form>

                        <x-button type="button" variant="danger" class="w-full" x-data @click="$dispatch('open-modal', 'reject-news-post')">
                            {{ __('Reject') }}
                        </x-button>
                    @endcan

                    @can('publish', $newsPost)
                        <form method="POST" action="{{ route('admin.news.publish', $newsPost) }}">
                            @csrf
                            <x-button type="submit" class="w-full">{{ __('Publish') }}</x-button>
                        </form>
                    @endcan

                    @can('archive', $newsPost)
                        <form method="POST" action="{{ route('admin.news.archive', $newsPost) }}">
                            @csrf
                            <x-button type="submit" variant="secondary" class="w-full">{{ __('Archive') }}</x-button>
                        </form>
                    @endcan
                </div>
            </div>

            <div class="bg-white border border-sand-200 rounded-xl p-6 text-sm space-y-2">
                <h2 class="font-semibold text-sand-900 mb-2">{{ __('Timeline') }}</h2>
                <div class="flex justify-between"><span class="text-sand-500">{{ __('Submitted') }}</span><span class="text-sand-900">{{ $newsPost->submitted_at?->format('d M, Y') ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-sand-500">{{ __('Reviewed') }}</span><span class="text-sand-900">{{ $newsPost->reviewed_at?->format('d M, Y') ?? '—' }}</span></div>
                <div class="flex justify-between"><span class="text-sand-500">{{ __('Published') }}</span><span class="text-sand-900">{{ $newsPost->published_at?->format('d M, Y') ?? '—' }}</span></div>
            </div>
        </div>
    </div>

    <x-modal name="reject-news-post" maxWidth="md">
        <form method="POST" action="{{ route('admin.news.reject', $newsPost) }}" class="p-6">
            @csrf
            <h2 class="text-lg font-semibold text-sand-900">{{ __('Reject Story') }}</h2>
            <p class="mt-1 text-sm text-sand-600">{{ __('A reason is required so the author knows what to fix.') }}</p>

            <div class="mt-4">
                <x-textarea name="rejection_reason" class="block w-full" rows="4" required></x-textarea>
                <x-input-error :messages="$errors->get('rejection_reason')" class="mt-2" />
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-secondary-button x-on:click="$dispatch('close')">{{ __('Cancel') }}</x-secondary-button>
                <x-button type="submit" variant="danger">{{ __('Reject Story') }}</x-button>
            </div>
        </form>
    </x-modal>
</x-admin-layout>

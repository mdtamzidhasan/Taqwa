<x-admin-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between w-full">
            <h1 class="text-lg font-semibold text-sand-900">{{ __('News & Stories') }}</h1>
            @can('create', \App\Models\NewsPost::class)
                <a href="{{ route('admin.news.create') }}">
                    <x-button>{{ __('New Story') }}</x-button>
                </a>
            @endcan
        </div>
    </x-slot>

    @if (session('status'))
        <x-alert type="success" class="mb-6">{{ session('status') }}</x-alert>
    @endif

    <form method="GET" class="bg-white border border-sand-200 rounded-xl p-4 mb-6 grid grid-cols-1 sm:grid-cols-6 gap-4">
        <div class="sm:col-span-2">
            <x-input-label for="search" :value="__('Search')" />
            <x-text-input id="search" name="search" class="mt-1 block w-full" :value="request('search')" placeholder="{{ __('Title or slug') }}" />
        </div>

        <div>
            <x-input-label for="status" :value="__('Status')" />
            <x-select id="status" name="status" class="mt-1 block w-full">
                <option value="">{{ __('All') }}</option>
                @foreach (\App\Enums\ContentStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>
                        {{ ucfirst(str_replace('_', ' ', $status->value)) }}
                    </option>
                @endforeach
            </x-select>
        </div>

        <div>
            <x-input-label for="author" :value="__('Author')" />
            <x-select id="author" name="author" class="mt-1 block w-full">
                <option value="">{{ __('All') }}</option>
                @foreach ($authors as $author)
                    <option value="{{ $author->id }}" @selected((string) request('author') === (string) $author->id)>{{ $author->name }}</option>
                @endforeach
            </x-select>
        </div>

        <div>
            <x-input-label for="from" :value="__('From')" />
            <x-text-input id="from" type="date" name="from" class="mt-1 block w-full" :value="request('from')" />
        </div>

        <div class="flex items-end gap-2">
            <x-input-label for="to" :value="__('To')" class="sr-only" />
            <x-text-input id="to" type="date" name="to" class="mt-1 block w-full" :value="request('to')" />
        </div>

        <div class="sm:col-span-6 flex items-center gap-2">
            <x-button type="submit" variant="secondary">{{ __('Filter') }}</x-button>
            <a href="{{ route('admin.news.index') }}" class="text-sm text-sand-500 hover:text-sand-700">{{ __('Reset') }}</a>
        </div>
    </form>

    @if ($newsPosts->isEmpty())
        <x-empty-state :title="__('No stories found')" :description="__('Try adjusting your filters.')" />
    @else
        <div class="bg-white border border-sand-200 rounded-xl overflow-hidden overflow-x-auto">
            <table class="min-w-full divide-y divide-sand-200 text-sm">
                <thead class="bg-sand-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Title') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Category') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Author') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Updated') }}</th>
                        <th class="px-4 py-3 text-left font-medium text-sand-500">{{ __('Status') }}</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-sand-100">
                    @foreach ($newsPosts as $newsPost)
                        @php
                            $statusColor = match ($newsPost->status->value) {
                                'published' => 'green',
                                'rejected' => 'red',
                                'pending_review' => 'yellow',
                                'archived' => 'gray',
                                default => 'sand',
                            };
                        @endphp
                        <tr>
                            <td class="px-4 py-3 font-medium text-sand-900">
                                {{ $newsPost->title_en }}
                                @if ($newsPost->is_featured)
                                    <x-badge color="yellow" class="ms-1">{{ __('Featured') }}</x-badge>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sand-700">{{ $newsPost->newsCategory?->name_en ?? '—' }}</td>
                            <td class="px-4 py-3 text-sand-700">{{ $newsPost->createdBy?->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-sand-500">{{ $newsPost->updated_at->format('d M, Y') }}</td>
                            <td class="px-4 py-3">
                                <x-badge :color="$statusColor">{{ ucfirst(str_replace('_', ' ', $newsPost->status->value)) }}</x-badge>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.news.show', $newsPost) }}" class="text-primary-700 hover:text-primary-800 font-medium">
                                    {{ __('View') }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $newsPosts->links() }}
        </div>
    @endif
</x-admin-layout>

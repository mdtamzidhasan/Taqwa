<x-admin-layout :title="__('nav.news')" :breadcrumbs="[[__('nav.news')]]">
    <x-admin.page-header :title="__('News & Stories')" :description="__('admin.news.description')">
        <x-slot name="actions">
            @can('create', \App\Models\NewsPost::class)
                <x-admin.button icon="plus" :href="route('admin.news.create')">{{ __('New Story') }}</x-admin.button>
            @endcan
        </x-slot>
    </x-admin.page-header>

    <x-admin.filter-bar :action="route('admin.news.index')" :active="collect(['search', 'status', 'author', 'from', 'to'])->contains(fn ($key) => request()->filled($key))" :resetLabel="__('Reset')">
        <x-admin.input name="search" icon="search" wrap="w-full sm:w-auto sm:flex-1 sm:basis-52" :label="__('Search')" :value="request('search')" :placeholder="__('Title or slug')" />
        <x-admin.select name="status" wrap="w-full sm:w-40" :label="__('Status')">
            <option value="">{{ __('All') }}</option>
            @foreach (\App\Enums\ContentStatus::cases() as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ __(ucfirst(str_replace('_', ' ', $status->value))) }}</option>
            @endforeach
        </x-admin.select>
        <x-admin.select name="author" wrap="w-full sm:w-44" :label="__('Author')">
            <option value="">{{ __('All') }}</option>
            @foreach ($authors as $author)
                <option value="{{ $author->id }}" @selected((string) request('author') === (string) $author->id)>{{ $author->name }}</option>
            @endforeach
        </x-admin.select>
        <x-admin.input name="from" type="date" wrap="w-full sm:w-40" :label="__('admin.news.from')" :value="request('from')" />
        <x-admin.input name="to" type="date" wrap="w-full sm:w-40" :label="__('admin.news.to')" :value="request('to')" />
    </x-admin.filter-bar>

    <x-admin.card flush>
        @if ($newsPosts->isEmpty())
            <x-admin.empty-state icon="news" :title="__('No stories found')" :description="__('Try adjusting your filters.')" />
        @else
            <x-admin.table :caption="__('admin.news.list')">
                <x-slot name="head">
                    <x-admin.th>{{ __('Title') }}</x-admin.th>
                    <x-admin.th>{{ __('Category') }}</x-admin.th>
                    <x-admin.th>{{ __('Author') }}</x-admin.th>
                    <x-admin.th>{{ __('Updated') }}</x-admin.th>
                    <x-admin.th>{{ __('Status') }}</x-admin.th>
                    <x-admin.th align="right"><span class="sr-only">{{ __('admin.actions') }}</span></x-admin.th>
                </x-slot>
                @foreach ($newsPosts as $newsPost)
                    <tr role="row">
                        <x-admin.td primary>
                            <div>
                                <span class="font-semibold">{{ $newsPost->title_en }}</span>
                                @if ($newsPost->is_featured)<x-admin.badge icon="star" class="ms-1">{{ __('Featured') }}</x-admin.badge>@endif
                            </div>
                        </x-admin.td>
                        <x-admin.td :label="__('Category')">{{ $newsPost->newsCategory?->name_en ?? '—' }}</x-admin.td>
                        <x-admin.td :label="__('Author')">{{ $newsPost->createdBy?->name ?? '—' }}</x-admin.td>
                        <x-admin.td :label="__('Updated')" class="text-stone-600">{{ \App\Support\LocalizedDate::format($newsPost->updated_at, pattern: 'j M Y') }}</x-admin.td>
                        <x-admin.td :label="__('Status')"><x-admin.status :value="$newsPost->status" /></x-admin.td>
                        <x-admin.td actions>
                            <x-admin.row-actions>
                                <x-admin.button variant="secondary" size="sm" icon="eye" :href="route('admin.news.show', $newsPost)">{{ __('View') }}<span class="sr-only">{{ $newsPost->title_en }}</span></x-admin.button>
                            </x-admin.row-actions>
                        </x-admin.td>
                    </tr>
                @endforeach
            </x-admin.table>
        @endif
    </x-admin.card>

    <x-admin.pagination :paginator="$newsPosts" />
</x-admin-layout>

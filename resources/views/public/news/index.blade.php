<x-public-layout
    :title="__('nav.news')"
    :description="__('public.news.description')"
>
    <x-public-heading :title="__('nav.news')" />
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-10 lg:pb-16">
        <form method="GET" action="{{ route('news.index') }}" class="flex gap-2 max-w-md" role="search">
            @if ($activeCategory !== '')
                <input type="hidden" name="category" value="{{ $activeCategory }}">
            @endif
            <label for="news-search" class="sr-only">{{ __('public.news.search_label') }}</label>
            <x-text-input id="news-search" type="search" name="search" class="block w-full" :value="$search" placeholder="{{ __('public.news.search_placeholder') }}" />
            <x-button type="submit" variant="secondary">{{ __('public.news.search_button') }}</x-button>
        </form>

        @if ($featuredStories->isNotEmpty() && $activeCategory === '' && $search === '')
            <div class="mt-10">
                <h2 class="text-lg font-semibold text-black">{{ __('public.news.featured_heading') }}</h2>
                <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-6">
                    @foreach ($featuredStories as $story)
                        <a href="{{ route('news.show', $story) }}" class="block rounded-xl border border-gray-200 bg-white overflow-hidden hover:shadow-sm">
                            @if ($story->featured_image)
                                <img src="{{ asset('storage/'.$story->featured_image) }}" alt="{{ $story->trans('title') }}" class="h-32 w-full object-cover">
                            @endif
                            <div class="p-4">
                                <x-badge color="green">{{ __('public.news.featured_badge') }}</x-badge>
                                <h3 class="mt-2 font-semibold text-black text-sm">{{ $story->trans('title') }}</h3>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($categories->isNotEmpty())
            <div class="mt-6 flex flex-wrap gap-2">
                <a href="{{ route('news.index', array_filter(['search' => $search ?: null])) }}" class="inline-flex items-center px-3 py-1.5 max-md:min-h-[44px] max-md:px-4 rounded-full text-sm {{ $activeCategory === '' ? 'bg-orange-700 text-white border border-orange-700' : 'bg-white text-black border border-gray-300 hover:border-orange-500 hover:text-orange-700' }}">
                    {{ __('public.programs.all') }}
                </a>
                @foreach ($categories as $category)
                    <a href="{{ route('news.index', array_filter(['category' => $category->slug, 'search' => $search ?: null])) }}" class="inline-flex items-center px-3 py-1.5 max-md:min-h-[44px] max-md:px-4 rounded-full text-sm {{ $activeCategory === $category->slug ? 'bg-orange-700 text-white border border-orange-700' : 'bg-white text-black border border-gray-300 hover:border-orange-500 hover:text-orange-700' }}">
                        {{ $category->trans('name') }}
                    </a>
                @endforeach
            </div>
        @endif

        @if ($newsPosts->isEmpty())
            <div class="mt-8">
                <x-empty-state
                    :title="__('public.news.empty_title')"
                    :description="__('public.news.empty_description')"
                />
            </div>
        @else
            <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($newsPosts as $newsPost)
                    <a href="{{ route('news.show', $newsPost) }}" class="block rounded-xl border border-gray-200 overflow-hidden hover:shadow-sm">
                        @if ($newsPost->featured_image)
                            <img src="{{ asset('storage/'.$newsPost->featured_image) }}" alt="{{ $newsPost->trans('title') }}" class="h-40 w-full object-cover">
                        @endif
                        <div class="p-6">
                            <time class="text-xs text-black" datetime="{{ $newsPost->published_at?->toDateString() }}">
                                {{ \App\Support\LocalizedDate::format($newsPost->published_at) }}
                            </time>
                            <h2 class="mt-1 font-semibold text-black">{{ $newsPost->trans('title') }}</h2>
                            @if ($newsPost->trans('excerpt'))
                                <p class="mt-2 text-sm text-black line-clamp-3">{{ $newsPost->trans('excerpt') }}</p>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="mt-8">
                {{ $newsPosts->links() }}
            </div>
        @endif
    </div>
</x-public-layout>

<x-public-layout
    :title="$newsPost->trans('title')"
    :description="$newsPost->trans('excerpt') ?? $newsPost->seo_description"
    :image="$newsPost->featured_image ? asset('storage/'.$newsPost->featured_image) : null"
    type="article"
>
    @push('structured-data')
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'NewsArticle',
                'headline' => $newsPost->trans('title'),
                'datePublished' => $newsPost->published_at?->toAtomString(),
                'author' => ['@type' => 'Organization', 'name' => __('nav.app_name')],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
        </script>
    @endpush

    <article class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-16">
        @isset($isPreview)
            <div class="mb-6 rounded-lg bg-white border border-gray-200 border-l-4 border-l-orange-500 px-4 py-2 text-sm text-black">
                {{ __('Preview mode — this is how the story will look once published.') }}
            </div>
        @endisset

        <a href="{{ route('news.index') }}" class="inline-flex items-center text-sm font-medium text-orange-700 hover:text-orange-800 max-lg:min-h-[44px]">&larr; {{ __('nav.news') }}</a>

        @if ($newsPost->newsCategory)
            <div class="mt-4">
                <x-badge color="sand">{{ $newsPost->newsCategory->trans('name') }}</x-badge>
            </div>
        @endif

        <h1 class="mt-2 text-2xl sm:text-3xl font-semibold text-black">{{ $newsPost->trans('title') }}</h1>

        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-black">
            <time datetime="{{ $newsPost->published_at?->toDateString() }}">
                {{ \App\Support\LocalizedDate::format($newsPost->published_at) }}
            </time>
            @if ($newsPost->author_name)
                <span>&middot; {{ __('By :author', ['author' => $newsPost->author_name]) }}</span>
            @endif
            @if ($newsPost->event_date)
                <span>&middot; {{ __('Event date: :date', ['date' => \App\Support\LocalizedDate::format($newsPost->event_date)]) }}</span>
            @endif
        </div>

        @if ($newsPost->featured_image)
            <img src="{{ asset('storage/'.$newsPost->featured_image) }}" alt="{{ $newsPost->trans('title') }}" class="mt-6 w-full rounded-xl object-cover max-h-96">
        @endif

        <div class="mt-6 prose max-w-none text-black">
            {!! app(\App\Services\Content\HtmlSanitizer::class)->sanitize($newsPost->trans('body')) !!}
        </div>

        @if ($newsPost->source)
            <p class="mt-4 text-xs text-black">{{ __('Source: :source', ['source' => $newsPost->source]) }}</p>
        @endif

        @if ($newsPost->galleryImages->isNotEmpty())
            <div class="mt-8 grid grid-cols-2 sm:grid-cols-3 gap-3">
                @foreach ($newsPost->galleryImages as $image)
                    <img src="{{ asset('storage/'.$image->path) }}" alt="" class="h-32 w-full rounded-lg object-cover">
                @endforeach
            </div>
        @endif

        <div class="mt-8 pt-6 border-t border-gray-200">
            <h2 class="text-sm font-semibold text-black">{{ __('public.news.share_heading') }}</h2>
            <div class="mt-2 flex gap-3 text-sm">
                <a class="text-orange-700 hover:text-orange-800 max-md:flex max-md:min-h-[44px] max-md:min-w-[44px] max-md:items-center max-md:justify-center max-md:rounded-full max-md:border max-md:border-gray-300 max-md:px-4 max-md:font-semibold" target="_blank" rel="noopener noreferrer"
                    href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('news.show', $newsPost)) }}">Facebook</a>
                <a class="text-orange-700 hover:text-orange-800 max-md:flex max-md:min-h-[44px] max-md:min-w-[44px] max-md:items-center max-md:justify-center max-md:rounded-full max-md:border max-md:border-gray-300 max-md:px-4 max-md:font-semibold" target="_blank" rel="noopener noreferrer"
                    href="https://twitter.com/intent/tweet?url={{ urlencode(route('news.show', $newsPost)) }}&text={{ urlencode($newsPost->trans('title')) }}">X</a>
                <a class="text-orange-700 hover:text-orange-800 max-md:flex max-md:min-h-[44px] max-md:min-w-[44px] max-md:items-center max-md:justify-center max-md:rounded-full max-md:border max-md:border-gray-300 max-md:px-4 max-md:font-semibold" target="_blank" rel="noopener noreferrer"
                    href="https://wa.me/?text={{ urlencode($newsPost->trans('title').' '.route('news.show', $newsPost)) }}">WhatsApp</a>
            </div>
        </div>
    </article>

    @if ($related->isNotEmpty())
        <section class="bg-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-16">
                <h2 class="text-xl font-semibold text-black">{{ __('public.news.related') }}</h2>
                <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-6">
                    @foreach ($related as $relatedPost)
                        <a href="{{ route('news.show', $relatedPost) }}" class="block rounded-xl border border-gray-200 bg-white p-6 hover:shadow-sm">
                            <h3 class="font-semibold text-black">{{ $relatedPost->trans('title') }}</h3>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-public-layout>

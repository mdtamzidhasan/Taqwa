<x-public-layout
    :title="$program->trans('title')"
    :description="$program->trans('excerpt') ?? $program->seo_description"
    :image="$program->featured_image ? asset('storage/'.$program->featured_image) : null"
    type="article"
>
    @push('structured-data')
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $program->trans('title'),
                'datePublished' => $program->published_at?->toAtomString(),
                'author' => ['@type' => 'Organization', 'name' => __('nav.app_name')],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
        </script>
    @endpush

    <article class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <a href="{{ route('programs.index') }}" class="text-sm font-medium text-primary-700 hover:text-primary-800">&larr; {{ __('nav.programs') }}</a>

        @if ($program->programCategory)
            <div class="mt-4">
                <x-badge color="sand">{{ $program->programCategory->trans('name') }}</x-badge>
            </div>
        @endif

        <h1 class="mt-2 text-2xl sm:text-3xl font-semibold text-primary-900">{{ $program->trans('title') }}</h1>

        @if ($program->featured_image)
            <img src="{{ asset('storage/'.$program->featured_image) }}" alt="{{ $program->trans('title') }}" class="mt-6 w-full rounded-xl object-cover max-h-96">
        @endif

        <div class="mt-6 prose prose-sand max-w-none text-sand-700">
            {!! nl2br(e($program->trans('body'))) !!}
        </div>

        @if ($program->donationCategory)
            <div class="mt-8 rounded-xl border border-primary-200 bg-primary-50 p-6 flex items-center justify-between flex-wrap gap-4">
                <span class="text-sm text-primary-800">{{ __('public.programs.support_directly') }}</span>
                <a href="{{ route('donations.create', ['category_id' => $program->donationCategory->id]) }}" class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium text-white bg-primary-700 hover:bg-primary-800">
                    {{ __('nav.donate') }}
                </a>
            </div>
        @endif
    </article>

    @if ($related->isNotEmpty())
        <section class="bg-sand-50">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
                <h2 class="text-xl font-semibold text-primary-900">{{ __('public.programs.related') }}</h2>
                <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-6">
                    @foreach ($related as $relatedProgram)
                        <a href="{{ route('programs.show', $relatedProgram) }}" class="block rounded-xl border border-sand-200 bg-white p-6 hover:shadow-sm">
                            <h3 class="font-semibold text-primary-900">{{ $relatedProgram->trans('title') }}</h3>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif
</x-public-layout>

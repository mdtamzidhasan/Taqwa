<x-public-layout
    :title="$page?->seo_title ?? $page?->trans('title') ?? __('nav.about')"
    :description="$page?->seo_description ?? __('public.about.description')"
>
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <h1 class="text-3xl font-bold text-black">{{ $page?->trans('title') ?? __('nav.about') }}</h1>

        @if ($page)
            <div class="mt-6 prose max-w-none text-black">
                {!! nl2br(e($page->trans('body'))) !!}
            </div>
        @else
            <p class="mt-4 text-black">
                {{ __('nav.app_name') }} {{ __('public.about.fallback_body') }}
            </p>
        @endif
    </div>
</x-public-layout>

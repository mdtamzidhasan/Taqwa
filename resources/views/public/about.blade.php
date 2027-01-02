<x-public-layout
    :title="$page?->seo_title ?? $page?->trans('title') ?? __('nav.about')"
    :description="$page?->seo_description ?? __('public.about.description')"
>
    <x-public-heading width="max-w-3xl" :title="$page?->trans('title') ?? __('nav.about')" />
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 pt-6 pb-10 lg:pb-16">
        @if ($page)
            <div class="leading-relaxed prose max-w-none text-black">
                {!! nl2br(e($page->trans('body'))) !!}
            </div>
        @else
            <p class="leading-relaxed text-black">
                {{ __('nav.app_name') }} {{ __('public.about.fallback_body') }}
            </p>
        @endif
    </div>
</x-public-layout>

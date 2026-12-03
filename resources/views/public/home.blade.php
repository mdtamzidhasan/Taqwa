<x-public-layout>
    {{--
        Hero: the photo is portrait, so the girl sits on the right and the rest of the band is filled
        with a light orange; the photo's edges fade into it. A dark gradient from
        the left keeps the white/orange text readable.
        Photo: supplied by the project owner (girl holding red roses).
    --}}
    <section class="relative isolate overflow-hidden bg-gradient-to-b from-orange-100 to-orange-200" aria-labelledby="hero-title">
        <img
            src="{{ asset('images/hero-girl-roses.jpg') }}"
            alt="{{ __('home.hero_image_alt') }}"
            class="absolute -z-10 top-0 right-0 h-[108%] w-auto max-w-none lg:right-[6%]"
            style="-webkit-mask-image: linear-gradient(to right, transparent, #000 30%, #000 75%, transparent); mask-image: linear-gradient(to right, transparent, #000 30%, #000 75%, transparent);"
            fetchpriority="high"
        >
        <div class="absolute inset-0 -z-10 bg-black/55 sm:bg-transparent sm:bg-gradient-to-r sm:from-black/85 sm:via-black/55 sm:to-transparent" aria-hidden="true"></div>

        {{-- Top padding leaves room for the transparent navbar (h-16) that sits on the photo --}}
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-28 pb-14 sm:pt-32 sm:pb-16 lg:pt-32 lg:pb-20">
            <div class="max-w-2xl">
                <p class="inline-flex items-center gap-2 text-sm font-semibold uppercase tracking-wider text-white">
                    <svg class="h-5 w-5 text-orange-400" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M11.645 20.91l-.007-.003-.022-.012a15.247 15.247 0 01-.383-.218 25.18 25.18 0 01-4.244-3.17C4.688 15.36 2.25 12.174 2.25 8.25 2.25 5.322 4.714 3 7.688 3A5.5 5.5 0 0112 5.052 5.5 5.5 0 0116.313 3c2.973 0 5.437 2.322 5.437 5.25 0 3.925-2.438 7.111-4.739 9.256a25.175 25.175 0 01-4.244 3.17 15.247 15.247 0 01-.383.219l-.022.012-.007.004-.003.001a.752.752 0 01-.704 0l-.003-.001z" />
                    </svg>
                    {{ __('home.hero_welcome') }}
                </p>

                <h1 id="hero-title" class="mt-4 text-3xl sm:text-4xl lg:text-5xl font-bold leading-tight text-white">
                    <span class="text-orange-400">{{ __('home.hero_title_highlight') }}</span>
                    {{ __('home.hero_title_rest') }}
                </h1>

                <p class="mt-5 text-base sm:text-lg text-gray-100 max-w-xl">
                    {{ __('home.hero_description') }}
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <a href="{{ route('donations.create') }}" class="inline-flex items-center gap-2 px-7 py-3 rounded-full text-lg font-bold text-white bg-orange-700 hover:bg-orange-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-300 focus-visible:ring-offset-2 focus-visible:ring-offset-gray-900 shadow-md">
                        {{ __('home.hero_donate') }}
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M3 10a.75.75 0 01.75-.75h10.638L10.23 5.29a.75.75 0 111.04-1.08l5.5 5.25a.75.75 0 010 1.08l-5.5 5.25a.75.75 0 11-1.04-1.08l4.158-3.96H3.75A.75.75 0 013 10z" clip-rule="evenodd" />
                        </svg>
                    </a>
                    <a href="{{ route('programs.index') }}" class="inline-flex items-center px-7 py-3 rounded-full text-lg font-bold text-white border-2 border-white/80 hover:bg-white hover:text-gray-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-gray-900">
                        {{ __('home.hero_programs') }}
                    </a>
                </div>

                <ul class="mt-8 flex flex-col sm:flex-row gap-3 sm:gap-8 text-white font-medium">
                    @foreach (['hero_point_education', 'hero_point_families'] as $point)
                        <li class="inline-flex items-center gap-2">
                            <svg class="h-5 w-5 text-orange-400 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                            </svg>
                            {{ __('home.'.$point) }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <x-empty-state
            :title="__('Programs coming soon')"
            :description="__('Published programs will appear here once the content team adds them.')"
        />
    </section>
</x-public-layout>

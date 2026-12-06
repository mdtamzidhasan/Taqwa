<x-public-layout
    :description="__('public.seo.ngo_description')"
>
    @push('structured-data')
        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'NGO',
                'name' => __('nav.app_name'),
                'url' => route('home'),
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}
        </script>
    @endpush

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
            class="hero-photo absolute -z-10 inset-0 h-full w-full object-cover object-[25%_center]
                   sm:inset-auto sm:top-0 sm:-right-[15%] md:-right-[8%] sm:h-[108%] sm:w-auto sm:max-w-none lg:right-[6%]"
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
                    <span class="text-orange-400 md:block lg:inline">{{ __('home.hero_title_highlight') }}</span>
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

    {{-- Make Your Donation --}}
    <section id="donate" class="relative -mt-6 sm:-mt-8 z-10">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl bg-white border-2 border-orange-500 shadow-lg px-5 py-6 sm:px-8 sm:py-7">
                <h2 class="text-center text-lg sm:text-xl font-semibold text-black">
                    @php $highlight = e(__('public.home.donation_intro_highlight')); @endphp
                    {!! str_replace($highlight, '<span class="text-orange-400">'.$highlight.'</span>', e(__('public.home.donation_intro'))) !!}
                </h2>

                @if (session('status') === 'quick-donation-submitted')
                    <x-alert type="success" class="mt-4">
                        {{ __('public.home.quick_donate_success', ['number' => session('donationNumber')]) }}
                    </x-alert>
                @endif

                @if ($featuredCategories->isEmpty())
                    <x-empty-state
                        :title="__('public.home.no_funds_title')"
                        :description="__('public.home.no_funds_description')"
                        class="mt-6"
                    />
                @else
                    @if ($errors->any())
                        <x-alert type="error" class="mt-4">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-alert>
                    @endif

                    <form method="POST" action="{{ route('donations.quick-store') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-[1.4fr,1.4fr,1fr,auto] gap-3 sm:items-end">
                        @csrf

                        <div class="absolute -left-[9999px]" aria-hidden="true">
                            <label for="{{ $honeypotField }}">Website</label>
                            <input type="text" id="{{ $honeypotField }}" name="{{ $honeypotField }}" tabindex="-1" autocomplete="off">
                        </div>
                        <input type="hidden" name="{{ $timestampField }}" value="{{ $renderedAtToken }}">

                        <div>
                            <x-input-label for="quick_category_id" :value="__('public.donations.fund')" />
                            <x-select id="quick_category_id" name="donation_category_id" class="mt-1 block w-full py-1.5 text-sm">
                                @foreach ($featuredCategories as $category)
                                    <option value="{{ $category->id }}" @selected(old('donation_category_id') == $category->id)>{{ $category->trans('name') }}</option>
                                @endforeach
                            </x-select>
                            <x-input-error :messages="$errors->get('donation_category_id')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="quick_contact" :value="__('public.home.quick_donate_contact')" />
                            <x-text-input id="quick_contact" type="text" name="contact" class="mt-1 block w-full py-1.5 text-sm" :value="old('contact')" placeholder="you@example.com" />
                            <x-input-error :messages="$errors->get('contact')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="quick_amount" :value="__('public.donations.amount')" />
                            <div class="relative mt-1">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-sm text-black">৳</span>
                                <x-text-input id="quick_amount" type="number" name="amount" min="1" step="1" class="block w-full py-1.5 pl-6 text-sm" :value="old('amount')" placeholder="500" />
                            </div>
                            <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                        </div>

                        <x-button type="submit" class="w-full sm:w-auto">{{ __('nav.donate') }}</x-button>
                    </form>

                    <p class="mt-3 text-center text-xs text-black">
                        {{ __('public.home.donation_box_note') }}
                    </p>
                @endif
            </div>
        </div>
    </section>

    {{-- Featured programs --}}
    <section class="bg-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
            <div class="flex items-center justify-between">
                <h2 class="text-2xl font-semibold text-black">{{ __('nav.programs') }}</h2>
                <a href="{{ route('programs.index') }}" class="text-sm font-medium text-orange-700 hover:text-orange-800">{{ __('public.home.view_all') }} &rarr;</a>
            </div>

            @if ($featuredPrograms->isEmpty())
                <x-empty-state
                    :title="__('public.home.programs_empty_title')"
                    :description="__('public.home.programs_empty_description')"
                    class="mt-8"
                />
            @else
                <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-6">
                    @foreach ($featuredPrograms as $program)
                        <a href="{{ route('programs.show', $program) }}" class="block rounded-xl border border-gray-200 bg-white overflow-hidden hover:shadow-sm">
                            @if ($program->featured_image)
                                <img src="{{ asset('storage/'.$program->featured_image) }}" alt="{{ $program->trans('title') }}" class="h-40 w-full object-cover">
                            @endif
                            <div class="p-6">
                                <h3 class="font-semibold text-black">{{ $program->trans('title') }}</h3>
                                @if ($program->trans('excerpt'))
                                    <p class="mt-2 text-sm text-black line-clamp-3">{{ $program->trans('excerpt') }}</p>
                                @endif
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- About summary --}}
    <section class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16 text-center">
        <h2 class="text-2xl font-semibold text-black">{{ __('nav.about') }}</h2>
        <p class="mt-4 text-black">
            {{ __('nav.app_name') }} {{ __('public.home.about_summary') }}
        </p>
        <a href="{{ route('about') }}" class="mt-4 inline-block text-sm font-medium text-orange-700 hover:text-orange-800">
            {{ __('public.home.learn_more') }} &rarr;
        </a>
    </section>

    {{-- Impact statistics --}}
    @if ($impactStatistics->isNotEmpty())
        <section class="bg-white border-y border-gray-200">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-8 text-center">
                    @foreach ($impactStatistics as $stat)
                        <div>
                            <div class="text-3xl font-bold text-orange-700">{{ $stat->value }}</div>
                            <div class="mt-1 text-sm text-black">{{ $stat->trans('label') }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- Recent news --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-semibold text-black">{{ __('nav.news') }}</h2>
            <a href="{{ route('news.index') }}" class="text-sm font-medium text-orange-700 hover:text-orange-800">{{ __('public.home.view_all') }} &rarr;</a>
        </div>

        @if ($recentNews->isEmpty())
            <x-empty-state
                :title="__('public.home.news_empty_title')"
                :description="__('public.home.news_empty_description')"
                class="mt-8"
            />
        @else
            <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-6">
                @foreach ($recentNews as $newsPost)
                    <a href="{{ route('news.show', $newsPost) }}" class="block rounded-xl border border-gray-200 overflow-hidden hover:shadow-sm">
                        @if ($newsPost->featured_image)
                            <img src="{{ asset('storage/'.$newsPost->featured_image) }}" alt="{{ $newsPost->trans('title') }}" class="h-40 w-full object-cover">
                        @endif
                        <div class="p-6">
                            <time class="text-xs text-black" datetime="{{ $newsPost->published_at?->toDateString() }}">
                                {{ \App\Support\LocalizedDate::format($newsPost->published_at) }}
                            </time>
                            <h3 class="mt-1 font-semibold text-black">{{ $newsPost->trans('title') }}</h3>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Membership CTA --}}
    <section class="bg-white">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16 text-center">
            <h2 class="text-2xl font-semibold text-black">{{ __('nav.become_member') }}</h2>
            <p class="mt-4 text-black">
                {{ __('public.home.membership_cta_body') }}
            </p>
            <a href="{{ route('membership.create') }}" class="mt-6 inline-flex items-center px-6 py-3 rounded-full text-sm font-bold text-white bg-orange-700 hover:bg-orange-800 shadow-sm">
                {{ __('nav.become_member') }}
            </a>
        </div>
    </section>

    {{-- Contact CTA --}}
    <section class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-16 text-center">
        <h2 class="text-2xl font-semibold text-black">{{ __('public.home.contact_cta_title') }}</h2>
        <p class="mt-4 text-black">
            {{ __('public.home.contact_cta_body') }}
        </p>
        <a href="{{ route('contact') }}" class="mt-6 inline-flex items-center px-6 py-3 rounded-full text-sm font-bold text-black bg-white border border-black hover:bg-black hover:text-white">
            {{ __('nav.contact') }}
        </a>
    </section>
</x-public-layout>

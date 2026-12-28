<x-public-layout :description="__('public.seo.ngo_description')">
    @push('structured-data')
        <script type="application/ld+json">
            {!! json_encode(['@context' => 'https://schema.org', '@type' => 'NGO', 'name' => __('nav.app_name'), 'url' => route('home')], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
        </script>
    @endpush

    <div class="home-page">
        <section class="home-hero" aria-labelledby="hero-title">
            <div class="home-container home-hero-grid">
                <div class="home-hero-copy">
                    <p class="home-eyebrow"><span aria-hidden="true"></span>{{ __('home.hero_welcome') }}</p>
                    <h1 id="hero-title"><span>{{ __('home.hero_title_highlight') }}</span> {{ __('home.hero_title_rest') }}</h1>
                    <p class="home-hero-description">{{ __('home.hero_description') }}</p>
                    <div class="home-actions">
                        <a href="{{ route('donations.create') }}" class="home-button">{{ __('home.hero_donate') }} <span aria-hidden="true">↗</span></a>
                        <a href="{{ route('programs.index') }}" class="home-button home-button-outline">{{ __('home.hero_programs') }} <span aria-hidden="true">→</span></a>
                    </div>
                    <div class="home-hero-values">
                        @foreach (['hero_point_education', 'hero_point_families'] as $point)
                            <span><svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="10" cy="10" r="8"/><path d="m6 10 3 3 5-6"/></svg>{{ __('home.'.$point) }}</span>
                        @endforeach
                    </div>
                </div>
                <div class="home-hero-visual">
                    <div class="home-photo-frame">
                        <img src="{{ asset('images/hero-girl-roses.jpg') }}" alt="{{ __('home.hero_image_alt') }}" width="640" height="760" fetchpriority="high">
                        <div class="home-photo-label"><span class="home-photo-heart" aria-hidden="true">♡</span><div><strong>{{ __('home.redesign.hero_caption') }}</strong><span>{{ __('home.redesign.hero_caption_detail') }}</span></div></div>
                    </div>
                    <span class="home-hero-stamp" aria-hidden="true">✦</span>
                </div>
            </div>
            <div class="home-hero-bottom"><div class="home-container"><span>{{ __('home.redesign.faith') }}</span><span>{{ __('home.redesign.dignity') }}</span><span>{{ __('home.redesign.together') }}</span></div></div>
        </section>

        <section id="donate" class="home-container home-donate-section" aria-labelledby="quick-donate-title">
            <div class="home-donation-card">
                <div class="home-donation-heading"><div><p class="home-eyebrow">{{ __('home.redesign.give_eyebrow') }}</p><h2 id="quick-donate-title">{{ __('public.home.donation_intro') }}</h2></div><span class="home-donation-symbol" aria-hidden="true">♡</span></div>
                @if ($featuredCategories->isEmpty())
                    <x-empty-state :title="__('public.home.no_funds_title')" :description="__('public.home.no_funds_description')" class="mt-6" />
                @else
                    @if ($errors->any())
                        <x-alert type="error" class="mt-4"><ul class="list-disc list-inside space-y-1">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></x-alert>
                    @endif
                    <form method="POST" action="{{ route('donations.quick-store') }}" class="home-donation-form">
                        @csrf

                        <div class="absolute -left-[9999px]" aria-hidden="true">
                            <label for="{{ $honeypotField }}">Website</label>
                            <input type="text" id="{{ $honeypotField }}" name="{{ $honeypotField }}" tabindex="-1" autocomplete="off">
                        </div>
                        <input type="hidden" name="{{ $timestampField }}" value="{{ $renderedAtToken }}">

                        <div>
                            <x-input-label for="quick_category_id" :value="__('public.donations.fund')" />
                            <x-select id="quick_category_id" name="donation_category_id" class="mt-2 block w-full py-3 text-sm">
                                @foreach ($featuredCategories as $category)
                                    <option value="{{ $category->id }}" @selected(old('donation_category_id') == $category->id)>{{ $category->trans('name') }}</option>
                                @endforeach
                            </x-select>
                            <x-input-error :messages="$errors->get('donation_category_id')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="quick_contact" :value="__('public.home.quick_donate_contact')" />
                            <x-text-input id="quick_contact" type="text" name="contact" class="mt-2 block w-full py-3 text-sm" :value="old('contact')" :placeholder="__('01XXXXXXXXX or you@example.com')" required />
                            <x-input-error :messages="$errors->get('contact')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="quick_amount" :value="__('public.donations.amount')" />
                            <div class="relative mt-2">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-sm text-black">৳</span>
                                <x-text-input id="quick_amount" type="number" name="amount" min="1" step="1" class="block w-full py-3 pl-6 text-sm" required :value="old('amount')" placeholder="500" />
                            </div>
                            <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                        </div>

                        <x-button type="submit" class="w-full min-h-[46px]">{{ __('nav.donate') }}</x-button>
                    </form>
                    <p class="home-checkout-note"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>{{ __('public.home.donation_box_note') }}</p>
                @endif
            </div>
        </section>

        <section class="home-container home-section" aria-labelledby="home-mission-title">
            <div class="home-about-grid">
                <div class="home-about-visual"><img src="{{ asset('images/hero-children.jpg') }}" alt="{{ __('home.redesign.children_alt') }}" width="1920" height="1280" loading="lazy"><div class="home-about-tag"><span aria-hidden="true">✦</span>{{ __('home.redesign.about_tag') }}</div></div>
                <div class="home-about-copy">
                    <p class="home-eyebrow">{{ __('nav.about') }}</p>
                    <h2 id="home-mission-title">{{ __('home.redesign.about_title') }}</h2>
                    <p>{{ __('nav.app_name') }} {{ __('public.home.about_summary') }}</p>
                    <div class="home-mission-values">
                        <div><span aria-hidden="true">01</span><div><h3>{{ __('home.redesign.value_one') }}</h3><p>{{ __('home.redesign.value_one_body') }}</p></div></div>
                        <div><span aria-hidden="true">02</span><div><h3>{{ __('home.redesign.value_two') }}</h3><p>{{ __('home.redesign.value_two_body') }}</p></div></div>
                    </div>
                    <a href="{{ route('about') }}" class="home-link">{{ __('public.home.learn_more') }} <span aria-hidden="true">↗</span></a>
                </div>
            </div>
        </section>

        <section class="home-programs home-section" aria-labelledby="home-programs-title">
            <div class="home-container">
                <div class="home-section-heading"><div><p class="home-eyebrow">{{ __('home.redesign.programs_eyebrow') }}</p><h2 id="home-programs-title">{{ __('home.redesign.programs_title') }}</h2><p>{{ __('public.programs.description') }}</p></div><a href="{{ route('programs.index') }}" class="home-link">{{ __('public.home.view_all') }} <span aria-hidden="true">↗</span></a></div>
                @if ($featuredPrograms->isEmpty())
                    <x-empty-state :title="__('public.home.programs_empty_title')" :description="__('public.home.programs_empty_description')" class="mt-8 bg-white rounded-2xl border border-orange-100" />
                @else
                    <div class="home-card-grid {{ $featuredPrograms->count() === 1 ? 'home-program-single' : ($featuredPrograms->count() === 2 ? 'home-card-pair' : '') }}">
                        @foreach ($featuredPrograms as $program)
                            <x-program-card :program="$program" />
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        @if ($impactStatistics->isNotEmpty())
            <section class="home-impact" aria-labelledby="home-impact-title"><div class="home-container"><div class="home-impact-heading"><p class="home-eyebrow">{{ __('home.redesign.impact_eyebrow') }}</p><h2 id="home-impact-title">{{ __('home.redesign.impact_title') }}</h2></div><div class="home-impact-grid">@foreach ($impactStatistics as $stat)<div><strong>{{ $stat->value }}</strong><span>{{ $stat->trans('label') }}</span></div>@endforeach</div></div></section>
        @endif

        <section class="home-container home-section" aria-labelledby="home-news-title">
            <div class="home-section-heading"><div><p class="home-eyebrow">{{ __('home.redesign.news_eyebrow') }}</p><h2 id="home-news-title">{{ __('nav.news') }}</h2></div><a href="{{ route('news.index') }}" class="home-link">{{ __('public.home.view_all') }} <span aria-hidden="true">↗</span></a></div>
            @if ($recentNews->isEmpty())
                <x-empty-state :title="__('public.home.news_empty_title')" :description="__('public.home.news_empty_description')" class="mt-8 rounded-2xl border border-orange-100" />
            @else
                <div class="home-card-grid {{ $recentNews->count() < 3 ? 'home-card-pair' : '' }}">
                    @foreach ($recentNews as $newsPost)
                        <a href="{{ route('news.show', $newsPost) }}" class="home-news-card">
                            @if ($newsPost->featured_image)
                                <img src="{{ asset('storage/'.$newsPost->featured_image) }}" alt="{{ $newsPost->trans('title') }}" loading="lazy" class="home-news-image">
                            @else
                                <div class="home-news-placeholder" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 7h8M8 11h8M8 15h5"/></svg></div>
                            @endif
                            <div class="home-news-body"><time datetime="{{ $newsPost->published_at?->toDateString() }}">{{ \App\Support\LocalizedDate::format($newsPost->published_at) }}</time><h3>{{ $newsPost->trans('title') }}</h3><span class="home-link">{{ __('public.home.learn_more') }} <span aria-hidden="true">↗</span></span></div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="home-container home-join-section" aria-labelledby="home-join-title"><div class="home-join"><div class="home-join-copy"><p class="home-eyebrow">{{ __('home.redesign.join_eyebrow') }}</p><h2 id="home-join-title">{{ __('home.redesign.join_title') }}</h2><p>{{ __('public.home.membership_cta_body') }}</p><div class="home-actions"><a href="{{ route('membership.create') }}" class="home-button">{{ __('nav.become_member') }} <span aria-hidden="true">↗</span></a><a href="{{ route('contact') }}" class="home-join-contact">{{ __('nav.contact') }} <span aria-hidden="true">→</span></a></div></div><span class="home-join-art" aria-hidden="true">♡</span></div></section>
    </div>
</x-public-layout>

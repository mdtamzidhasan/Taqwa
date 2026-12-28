<x-dynamic-component :component="$isDashboard ? 'app-layout' : 'public-layout'" :title="$program->trans('title')" :description="$program->trans('excerpt')">

@if($isDashboard)<x-slot name="header"><h1 class="text-lg font-semibold">{{ __('nav.programs') }}</h1></x-slot>
@endif
    @php $indexRoute = $isDashboard ? 'dashboard.programs.index' : 'programs.index'; $detailRoute = $isDashboard ? 'dashboard.programs.show' : 'programs.show'; @endphp
    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:px-8">
        <a href="{{ route($indexRoute) }}" class="text-sm font-semibold text-orange-700">&larr; {{ __('nav.programs') }}</a>
        <div class="mt-6 grid grid-cols-1 items-start gap-8 lg:grid-cols-3">
            <article class="lg:col-span-2">

@if($program->programCategory)<x-badge>{{ $program->programCategory->trans('name') }}</x-badge>
@endif
                <h1 class="mt-3 text-3xl font-bold text-black">{{ $program->trans('title') }}</h1>

@if($program->featured_image)<img src="{{ asset('storage/'.$program->featured_image) }}" alt="{{ $program->trans('title') }}" class="mt-6 max-h-96 w-full rounded-xl object-cover">
@endif

@if($program->youtube_video_id)
                    <div class="mt-6 aspect-video overflow-hidden rounded-xl bg-black"><iframe src="https://www.youtube-nocookie.com/embed/{{ $program->youtube_video_id }}" title="{{ $program->trans('title') }}" class="h-full w-full border-0" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>

@endif
                <div class="mt-6 whitespace-pre-wrap break-words text-base leading-relaxed text-gray-800">{{ $program->trans('body') }}</div>
            </article>
            <aside class="lg:sticky lg:top-6">

@if($program->donationCategory?->is_active)
                    <x-program-donation-card :programs="$donationPrograms" :selected="$program->id" :honeypot-field="$honeypotField" :timestamp-field="$timestampField" :rendered-at-token="$renderedAtToken" />

@else<x-alert>{{ __('programs.donations_closed') }}</x-alert>
@endif
            </aside>
        </div>

@if($related->isNotEmpty())<section class="mt-14"><h2 class="text-xl font-bold">{{ __('public.programs.related') }}</h2><div class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-3">
@foreach($related as $item)<x-program-card :program="$item" :detail-route="$detailRoute" />
@endforeach</div></section>
@endif
    </div>
</x-dynamic-component>

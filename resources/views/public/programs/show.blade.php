@if ($isDashboard)
@include('dashboard.programs.show')
@else
<x-public-layout :title="$program->trans('title')" :description="$program->trans('excerpt')">

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:py-10 lg:px-8">
        <a href="{{ route('programs.index') }}" class="inline-flex items-center text-sm font-semibold text-orange-700 max-lg:min-h-[44px]">&larr; {{ __('nav.programs') }}</a>
        <div class="mt-2 grid grid-cols-1 items-start lg:mt-6 gap-8 lg:grid-cols-3">
            <article class="lg:col-span-2">

@if($program->programCategory)<x-badge>{{ $program->programCategory->trans('name') }}</x-badge>
@endif
                <h1 class="mt-3 text-[1.625rem] font-bold leading-snug text-black lg:text-3xl">{{ $program->trans('title') }}</h1>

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
@foreach($related as $item)<x-program-card :program="$item" />
@endforeach</div></section>
@endif
    </div>
</x-public-layout>
@endif

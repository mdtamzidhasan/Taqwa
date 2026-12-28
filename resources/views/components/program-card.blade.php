@props(['program', 'detailRoute' => 'programs.show'])
<a href="{{ route($detailRoute, $program) }}" class="group flex h-full flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white transition hover:border-orange-500 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-orange-500">

@if ($program->featured_image)
        <img src="{{ asset('storage/'.$program->featured_image) }}" alt="{{ $program->trans('title') }}" class="h-44 w-full object-cover" loading="lazy">

@elseif ($program->youtube_video_id)
        <img src="https://i.ytimg.com/vi/{{ $program->youtube_video_id }}/hqdefault.jpg" alt="{{ $program->trans('title') }}" class="h-44 w-full object-cover" loading="lazy" referrerpolicy="no-referrer">

@else
        <div class="flex h-32 items-center justify-center bg-gradient-to-br from-orange-50 to-emerald-50 text-orange-700" aria-hidden="true"><svg class="h-14 w-14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 21s-9-5.5-9-12a5 5 0 019-3 5 5 0 019 3c0 6.5-9 12-9 12z" /></svg></div>

@endif
    <div class="flex flex-1 flex-col p-5">

@if ($program->programCategory)<span class="mb-3 text-xs font-semibold uppercase tracking-wide text-orange-700">{{ $program->programCategory->trans('name') }}</span>
@endif
        <h2 class="text-lg font-bold text-black group-hover:text-orange-700">{{ $program->trans('title') }}</h2>
        <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-gray-700">{{ $program->trans('excerpt') ?: \Illuminate\Support\Str::limit(strip_tags($program->trans('body') ?? ''), 180) }}</p>
        <span class="mt-4 pt-2 text-sm font-semibold text-orange-700">{{ __('programs.details') }} &rarr;</span>
    </div>
</a>

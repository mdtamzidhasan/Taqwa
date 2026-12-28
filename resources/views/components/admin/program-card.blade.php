@props(['program', 'href'])

{{-- Program card for the signed-in area. The public website keeps its own <x-program-card>. --}}
@php
    $image = $program->featured_image
        ? asset('storage/'.$program->featured_image)
        : ($program->youtube_video_id ? 'https://i.ytimg.com/vi/'.$program->youtube_video_id.'/hqdefault.jpg' : null);
@endphp

<a href="{{ $href }}" class="group flex h-full min-w-0 flex-col overflow-hidden rounded-lg border border-stone-200 bg-white shadow-sm transition-colors hover:border-stone-400">
    @if ($image)
        <img src="{{ $image }}" alt="" class="h-40 w-full object-cover" loading="lazy" referrerpolicy="no-referrer">
    @else
        <span class="flex h-28 items-center justify-center bg-stone-100 text-stone-500"><x-icon name="programs" class="h-8 w-8" /></span>
    @endif
    <span class="flex flex-1 flex-col p-5">
        @if ($program->programCategory)<span class="mb-1 text-xs text-stone-600">{{ $program->programCategory->trans('name') }}</span>@endif
        <span class="break-words text-base font-semibold text-stone-900">{{ $program->trans('title') }}</span>
        <span class="mt-1.5 line-clamp-3 text-sm text-stone-600">{{ $program->trans('excerpt') ?: \Illuminate\Support\Str::limit(strip_tags($program->trans('body') ?? ''), 180) }}</span>
        <span class="mt-auto inline-flex items-center gap-1 pt-4 text-sm font-semibold text-orange-700 group-hover:text-orange-800 group-hover:underline">{{ __('programs.details') }}<x-icon name="arrow-right" class="h-4 w-4" /></span>
    </span>
</a>

@props(['program', 'href'])

{{-- Compact admin version of the public program card. --}}
@php
    $image = $program->featured_image
        ? asset('storage/'.$program->featured_image)
        : ($program->youtube_video_id ? 'https://i.ytimg.com/vi/'.$program->youtube_video_id.'/hqdefault.jpg' : null);
@endphp

<a href="{{ $href }}" class="flex min-w-0 gap-4 rounded-lg border border-stone-200 p-3 hover:border-stone-400 hover:bg-stone-50">
    @if ($image)
        <img src="{{ $image }}" alt="" class="h-16 w-20 shrink-0 rounded object-cover" loading="lazy" referrerpolicy="no-referrer">
    @else
        <span class="flex h-16 w-20 shrink-0 items-center justify-center rounded bg-stone-100 text-stone-500"><x-icon name="programs" class="h-6 w-6" /></span>
    @endif
    <span class="min-w-0">
        @if ($program->programCategory)<span class="block truncate text-xs text-stone-600">{{ $program->programCategory->trans('name') }}</span>@endif
        <span class="line-clamp-2 text-sm font-semibold text-stone-900">{{ $program->trans('title') }}</span>
    </span>
</a>

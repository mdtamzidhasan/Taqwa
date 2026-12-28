<x-app-layout :title="$program->trans('title')" :breadcrumbs="[[__('nav.programs'), route('dashboard.programs.index')], [$program->trans('title')]]">
    <x-admin.page-header :title="$program->trans('title')" :back="route('dashboard.programs.index')" :backLabel="__('nav.programs')">
        @if ($program->programCategory)
            <x-slot name="meta"><x-admin.badge icon="tag">{{ $program->programCategory->trans('name') }}</x-admin.badge></x-slot>
        @endif
    </x-admin.page-header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <x-admin.card :title="__('member-area.programs.about')" icon="programs" class="lg:col-span-2">
            <div class="space-y-6">
                @if ($program->featured_image)
                    <img src="{{ asset('storage/'.$program->featured_image) }}" alt="{{ $program->trans('title') }}" class="max-h-96 w-full rounded object-cover">
                @endif
                @if ($program->youtube_video_id)
                    <div class="aspect-video overflow-hidden rounded bg-stone-900"><iframe src="https://www.youtube-nocookie.com/embed/{{ $program->youtube_video_id }}" title="{{ $program->trans('title') }}" class="h-full w-full border-0" loading="lazy" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe></div>
                @endif
                <div class="max-w-3xl whitespace-pre-wrap break-words text-base leading-relaxed text-stone-800">{{ $program->trans('body') }}</div>
            </div>
        </x-admin.card>

        <div class="min-w-0 lg:sticky lg:top-24">
            @if ($program->donationCategory?->is_active)
                <x-admin.program-donation-card :programs="$donationPrograms" :selected="$program->id" />
            @else
                <x-admin.alert>{{ __('programs.donations_closed') }}</x-admin.alert>
            @endif
        </div>
    </div>

    @if ($related->isNotEmpty())
        <section>
            <h2 class="mb-3 text-base font-semibold">{{ __('public.programs.related') }}</h2>
            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($related as $item)
                    <x-admin.program-card :program="$item" :href="route('dashboard.programs.show', $item)" />
                @endforeach
            </div>
        </section>
    @endif
</x-app-layout>

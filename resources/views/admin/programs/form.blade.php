@php $heading = __($program->exists ? 'programs.edit' : 'programs.create'); @endphp

<x-admin-layout :title="$heading" :breadcrumbs="[[__('nav.programs'), route('admin.programs.index')], [$heading]]">
    <x-admin.page-header :title="$heading" :description="$program->exists ? $program->trans('title') : __('admin.programs.create_description')" :back="route('admin.programs.index')" :backLabel="__('nav.programs')">
        @if ($program->exists)
            <x-slot name="meta"><x-admin.status :value="$program->status" /></x-slot>
        @endif
        @can('category.manage')
            <x-slot name="actions">
                <x-admin.button variant="secondary" icon="tag" :href="route('admin.program-categories.index')">{{ __('programs.categories') }}</x-admin.button>
            </x-slot>
        @endcan
    </x-admin.page-header>

    @if ($categories->isEmpty())
        <x-admin.alert type="warning">{{ __('programs.need_category') }}</x-admin.alert>
    @endif

    <form method="POST" action="{{ $program->exists ? route('admin.programs.update', $program) : route('admin.programs.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        @csrf
        @if ($program->exists)
            @method('PUT')
        @endif

        <div class="min-w-0 space-y-6 lg:col-span-2">
            @foreach (['en', 'bn'] as $locale)
                <x-admin.card :title="__('admin.programs.content').' — '.__($locale === 'en' ? 'admin.programs.english' : 'admin.programs.bangla')" icon="language">
                    <div class="space-y-5">
                        <x-admin.input :name="'title_'.$locale" :label="__('programs.title_'.$locale)" :value="old('title_'.$locale, $program->{'title_'.$locale})" maxlength="200" lang="{{ $locale }}" required />
                        <x-admin.textarea :name="'body_'.$locale" rows="12" :label="__('programs.body_'.$locale)" :value="old('body_'.$locale, $program->{'body_'.$locale})" maxlength="100000" lang="{{ $locale }}" required />
                    </div>
                </x-admin.card>
            @endforeach
        </div>

        <div class="min-w-0 space-y-6">
            <x-admin.card :title="__('admin.programs.publishing')" icon="send">
                <div class="space-y-5">
                    <x-admin.select name="status" :label="__('programs.status')">
                        <option value="draft" @selected(old('status', $program->status?->value) !== 'published')>{{ __('programs.draft') }}</option>
                        @can('program.publish')
                            <option value="published" @selected(old('status', $program->status?->value) === 'published')>{{ __('programs.published') }}</option>
                        @endcan
                    </x-admin.select>
                    <x-admin.select name="program_category_id" :label="__('programs.category')" required>
                        <option value="">{{ __('programs.category') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('program_category_id', $program->program_category_id) === (string) $category->id)>{{ $category->trans('name') }}</option>
                        @endforeach
                    </x-admin.select>
                    <x-admin.button type="submit" icon="check" class="w-full" :disabled="$categories->isEmpty()">{{ __('programs.save') }}</x-admin.button>
                </div>
            </x-admin.card>

            <x-admin.card :title="__('admin.programs.media')" icon="photo">
                <div class="space-y-5">
                    <div x-data="{ preview: null }" class="space-y-3">
                        <x-admin.file name="featured_image" accept="image/jpeg,image/png,image/webp" :label="__('programs.image')" :hint="__('programs.image_help')"
                                      @change="if (preview) URL.revokeObjectURL(preview); preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null" />
                        <img x-show="preview" x-cloak :src="preview" alt="{{ __('programs.image_preview') }}" class="aspect-video w-full rounded border border-stone-200 object-cover">
                        @if ($program->featured_image)
                            <img x-show="!preview" src="{{ asset('storage/'.$program->featured_image) }}" alt="{{ $program->trans('title') }}" class="aspect-video w-full rounded border border-stone-200 object-cover">
                        @endif
                    </div>
                    <x-admin.input name="youtube_url" type="url" icon="play" :label="__('programs.video')" :hint="__('admin.programs.video_hint')" :value="old('youtube_url', $program->youtube_url)" placeholder="https://www.youtube.com/watch?v=..." maxlength="500" />
                </div>
            </x-admin.card>
        </div>
    </form>
</x-admin-layout>

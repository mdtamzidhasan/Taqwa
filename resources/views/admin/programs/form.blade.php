<x-admin-layout>
    <x-slot name="header"><h1 class="text-lg font-semibold">{{ __($program->exists ? 'programs.edit' : 'programs.create') }}</h1></x-slot>
    <div class="max-w-5xl space-y-6">
        <div class="flex flex-wrap justify-between gap-3"><a href="{{ route('admin.programs.index') }}" class="font-semibold text-orange-700">&larr; {{ __('nav.programs') }}</a>
@can('category.manage')<a href="{{ route('admin.program-categories.index') }}" class="text-orange-700 underline">{{ __('programs.categories') }}</a>
@endcan</div>

@if(session('status'))<x-alert type="success">{{ session('status') }}</x-alert>
@endif

@if($errors->any())<x-alert type="error"><ul class="list-inside list-disc">
@foreach($errors->all() as $error)<li>{{ $error }}</li>
@endforeach</ul></x-alert>
@endif

@if($categories->isEmpty())<x-alert>{{ __('programs.need_category') }}</x-alert>
@endif
        <form method="POST" action="{{ $program->exists ? route('admin.programs.update', $program) : route('admin.programs.store') }}" enctype="multipart/form-data" class="space-y-6 rounded-xl border border-gray-200 bg-white p-6">

@csrf
@if($program->exists)
@method('PUT')
@endif
            <div class="grid gap-6 sm:grid-cols-2"><div><x-input-label for="program_category_id" :value="__('programs.category')" /><x-select id="program_category_id" name="program_category_id" class="mt-1 w-full" required><option value="">{{ __('programs.category') }}</option>
@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('program_category_id', $program->program_category_id) === (string) $category->id)>{{ $category->trans('name') }}</option>
@endforeach</x-select></div>
            <div><x-input-label for="status" :value="__('programs.status')" /><x-select id="status" name="status" class="mt-1 w-full"><option value="draft" @selected(old('status', $program->status?->value) !== 'published')>{{ __('programs.draft') }}</option>
@can('program.publish')<option value="published" @selected(old('status', $program->status?->value) === 'published')>{{ __('programs.published') }}</option>
@endcan</x-select></div></div>
            <div class="grid gap-6 lg:grid-cols-2">
@foreach(['en', 'bn'] as $locale)<fieldset class="space-y-4"><legend class="font-bold">{{ $locale === 'en' ? 'English' : 'বাংলা' }}</legend><div><x-input-label :for="'title_'.$locale" :value="__('programs.title_'.$locale)" /><x-text-input :id="'title_'.$locale" :name="'title_'.$locale" :value="old('title_'.$locale, $program->{'title_'.$locale})" class="mt-1 w-full" maxlength="200" required /></div><div><x-input-label :for="'body_'.$locale" :value="__('programs.body_'.$locale)" /><textarea id="body_{{ $locale }}" name="body_{{ $locale }}" rows="12" class="mt-1 block w-full rounded-md border-gray-300" maxlength="100000" required>{{ old('body_'.$locale, $program->{'body_'.$locale}) }}</textarea></div></fieldset>
@endforeach</div>
            <div x-data="{ preview: null }" class="space-y-3">
                <x-input-label for="featured_image" :value="__('programs.image')" />
                <input id="featured_image" name="featured_image" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-gray-700 file:mr-4 file:rounded-lg file:border-0 file:bg-orange-50 file:px-4 file:py-2 file:font-semibold file:text-orange-700" @change="if (preview) URL.revokeObjectURL(preview); preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null" aria-describedby="featured_image_help">
                <p id="featured_image_help" class="text-sm text-gray-600">{{ __('programs.image_help') }}</p>
                <x-input-error :messages="$errors->get('featured_image')" />
                <img x-show="preview" x-cloak :src="preview" alt="{{ __('programs.image_preview') }}" class="max-h-64 w-full max-w-lg rounded-xl border border-gray-200 object-cover">
                @if($program->featured_image)
                    <img x-show="!preview" src="{{ asset('storage/'.$program->featured_image) }}" alt="{{ $program->trans('title') }}" class="max-h-64 w-full max-w-lg rounded-xl border border-gray-200 object-cover">
                @endif
            </div>
            <div><x-input-label for="youtube_url" :value="__('programs.video')" /><x-text-input id="youtube_url" name="youtube_url" type="url" :value="old('youtube_url', $program->youtube_url)" class="mt-1 w-full" placeholder="https://www.youtube.com/watch?v=..." maxlength="500" /></div>
            <x-primary-button :disabled="$categories->isEmpty()">{{ __('programs.save') }}</x-primary-button>
        </form>
    </div>
</x-admin-layout>

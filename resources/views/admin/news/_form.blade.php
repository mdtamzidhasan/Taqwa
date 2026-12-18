@php
    /** @var \App\Models\NewsPost|null $newsPost */
    $newsPost ??= null;
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="title_bn" :value="__('Bangla title')" />
        <x-text-input id="title_bn" name="title_bn" placeholder="{{ __('Story title in Bangla') }}" class="mt-1 block w-full" :value="old('title_bn', $newsPost?->title_bn)" required />
        <x-input-error :messages="$errors->get('title_bn')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="title_en" :value="__('English title')" />
        <x-text-input id="title_en" name="title_en" placeholder="{{ __('Story title in English') }}" class="mt-1 block w-full" :value="old('title_en', $newsPost?->title_en)" required />
        <x-input-error :messages="$errors->get('title_en')" class="mt-2" />
    </div>
</div>

<div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="slug" :value="__('Slug (optional)')" />
        <x-text-input id="slug" name="slug" class="mt-1 block w-full" :value="old('slug', $newsPost?->slug)" placeholder="{{ __('Auto-generated from the English title if left blank') }}" />
        <x-input-error :messages="$errors->get('slug')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="news_category_id" :value="__('Category')" />
        <x-select id="news_category_id" name="news_category_id" class="mt-1 block w-full">
            <option value="">{{ __('None') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('news_category_id', $newsPost?->news_category_id) == $category->id)>
                    {{ $category->name_en }}
                </option>
            @endforeach
        </x-select>
        <x-input-error :messages="$errors->get('news_category_id')" class="mt-2" />
    </div>
</div>

<div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="excerpt_bn" :value="__('Bangla excerpt (optional)')" />
        <x-textarea id="excerpt_bn" name="excerpt_bn" placeholder="{{ __('A one or two line summary in Bangla') }}" class="mt-1 block w-full" rows="2">{{ old('excerpt_bn', $newsPost?->excerpt_bn) }}</x-textarea>
        <x-input-error :messages="$errors->get('excerpt_bn')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="excerpt_en" :value="__('English excerpt (optional)')" />
        <x-textarea id="excerpt_en" name="excerpt_en" placeholder="{{ __('A one or two line summary in English') }}" class="mt-1 block w-full" rows="2">{{ old('excerpt_en', $newsPost?->excerpt_en) }}</x-textarea>
        <x-input-error :messages="$errors->get('excerpt_en')" class="mt-2" />
    </div>
</div>

<div class="mt-6">
    <x-input-label for="body_bn" :value="__('Bangla body')" />
    <div class="mt-1">
        <x-rich-editor name="body_bn" :value="$newsPost?->body_bn" />
    </div>
    <x-input-error :messages="$errors->get('body_bn')" class="mt-2" />
</div>

<div class="mt-6">
    <x-input-label for="body_en" :value="__('English body')" />
    <div class="mt-1">
        <x-rich-editor name="body_en" :value="$newsPost?->body_en" />
    </div>
    <x-input-error :messages="$errors->get('body_en')" class="mt-2" />
</div>

<div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-6">
    <div>
        <x-input-label for="author_name" :value="__('Author (optional)')" />
        <x-text-input id="author_name" name="author_name" placeholder="{{ __('Writer\'s name') }}" class="mt-1 block w-full" :value="old('author_name', $newsPost?->author_name)" />
        <x-input-error :messages="$errors->get('author_name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="source" :value="__('Source (optional)')" />
        <x-text-input id="source" name="source" placeholder="{{ __('e.g. newspaper name or website link') }}" class="mt-1 block w-full" :value="old('source', $newsPost?->source)" />
        <x-input-error :messages="$errors->get('source')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="event_date" :value="__('Event date (optional)')" />
        <x-text-input id="event_date" type="date" name="event_date" class="mt-1 block w-full" :value="old('event_date', $newsPost?->event_date?->toDateString())" />
        <x-input-error :messages="$errors->get('event_date')" class="mt-2" />
    </div>
</div>

<div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="featured_image" :value="__('Featured image (optional)')" />
        @if ($newsPost?->featured_image)
            <img src="{{ asset('storage/'.$newsPost->featured_image) }}" alt="" class="mt-2 h-24 rounded-lg object-cover">
        @endif
        <input id="featured_image" type="file" name="featured_image" accept="image/*" class="mt-2 block w-full text-sm">
        <x-input-error :messages="$errors->get('featured_image')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="gallery" :value="__('Image gallery (optional)')" />
        @if ($newsPost?->galleryImages->isNotEmpty())
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ($newsPost->galleryImages as $image)
                    <img src="{{ asset('storage/'.$image->path) }}" alt="" class="h-16 w-16 rounded-lg object-cover">
                @endforeach
            </div>
        @endif
        <input id="gallery" type="file" name="gallery[]" accept="image/*" multiple class="mt-2 block w-full text-sm">
        <x-input-error :messages="$errors->get('gallery')" class="mt-2" />
    </div>
</div>

<div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-6">
    <div>
        <x-input-label for="seo_title" :value="__('SEO title (optional)')" />
        <x-text-input id="seo_title" name="seo_title" placeholder="{{ __('Title shown in search results') }}" class="mt-1 block w-full" :value="old('seo_title', $newsPost?->seo_title)" />
        <x-input-error :messages="$errors->get('seo_title')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="seo_description" :value="__('SEO description (optional)')" />
        <x-textarea id="seo_description" name="seo_description" placeholder="{{ __('Short description shown in search results') }}" class="mt-1 block w-full" rows="2">{{ old('seo_description', $newsPost?->seo_description) }}</x-textarea>
        <x-input-error :messages="$errors->get('seo_description')" class="mt-2" />
    </div>
</div>

<div class="mt-6 flex items-center gap-2">
    <input id="is_featured" type="checkbox" name="is_featured" value="1" class="rounded border-gray-300 text-orange-600 shadow-sm focus:ring-orange-500" @checked(old('is_featured', $newsPost?->is_featured))>
    <label for="is_featured" class="text-sm text-black">{{ __('Feature this story on the homepage') }}</label>
</div>

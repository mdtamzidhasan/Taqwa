@php
    /** @var \App\Models\NewsPost|null $newsPost */
    $newsPost ??= null;
@endphp

{{-- Main column: the story. Sidebar: publishing details. Expects $submitLabel and $cancelUrl. --}}
<div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
    <div class="min-w-0 space-y-6 lg:col-span-2">
        <x-admin.card :title="__('admin.news.titles')" icon="news">
            <div class="grid gap-5 md:grid-cols-2">
                <x-admin.input name="title_bn" :label="__('Bangla title')" :placeholder="__('Story title in Bangla')" :value="old('title_bn', $newsPost?->title_bn)" required />
                <x-admin.input name="title_en" :label="__('English title')" :placeholder="__('Story title in English')" :value="old('title_en', $newsPost?->title_en)" required />
                <x-admin.textarea name="excerpt_bn" rows="3" :label="__('Bangla excerpt (optional)')" :placeholder="__('A one or two line summary in Bangla')" :value="old('excerpt_bn', $newsPost?->excerpt_bn)" />
                <x-admin.textarea name="excerpt_en" rows="3" :label="__('English excerpt (optional)')" :placeholder="__('A one or two line summary in English')" :value="old('excerpt_en', $newsPost?->excerpt_en)" />
            </div>
        </x-admin.card>

        <x-admin.card :title="__('admin.news.body')" icon="edit">
            <div class="space-y-6">
                <x-admin.editor name="body_bn" :label="__('Bangla body')" :value="$newsPost?->body_bn" required />
                <x-admin.editor name="body_en" :label="__('English body')" :value="$newsPost?->body_en" required />
            </div>
        </x-admin.card>

        <x-admin.card :title="__('admin.news.gallery')" icon="photo">
            @if ($newsPost?->galleryImages->isNotEmpty())
                <div class="mb-4 flex flex-wrap gap-2">
                    @foreach ($newsPost->galleryImages as $image)
                        <img src="{{ asset('storage/'.$image->path) }}" alt="{{ __('admin.news.image', ['number' => $loop->iteration]) }}" class="h-20 w-20 rounded border border-stone-200 object-cover">
                    @endforeach
                </div>
            @endif
            <x-admin.file id="gallery" name="gallery[]" errorKey="gallery" accept="image/*" multiple :label="__('Image gallery (optional)')" :hint="__('admin.news.gallery_hint')" />
        </x-admin.card>

        <x-admin.card :title="__('admin.news.seo')" icon="search">
            <div class="space-y-5">
                <x-admin.input name="seo_title" :label="__('SEO title (optional)')" :placeholder="__('Title shown in search results')" :value="old('seo_title', $newsPost?->seo_title)" />
                <x-admin.textarea name="seo_description" rows="2" :label="__('SEO description (optional)')" :placeholder="__('Short description shown in search results')" :value="old('seo_description', $newsPost?->seo_description)" />
            </div>
        </x-admin.card>
    </div>

    <div class="min-w-0 space-y-6">
        <x-admin.card :title="__('admin.news.publishing')" icon="send">
            <x-admin.status :value="$newsPost?->status ?? 'draft'" />
            <div class="mt-4"><x-admin.checkbox name="is_featured" :label="__('Feature this story on the homepage')" :checked="(bool) old('is_featured', $newsPost?->is_featured)" /></div>
            <div class="mt-5 flex flex-wrap gap-2">
                <x-admin.button type="submit" icon="check" class="flex-1">{{ $submitLabel }}</x-admin.button>
                <x-admin.button variant="secondary" :href="$cancelUrl">{{ __('Cancel') }}</x-admin.button>
            </div>
        </x-admin.card>

        <x-admin.card :title="__('admin.news.featured_image')" icon="photo">
            @if ($newsPost?->featured_image)
                <img src="{{ asset('storage/'.$newsPost->featured_image) }}" alt="{{ __('admin.news.featured_image') }}" class="mb-4 aspect-video w-full rounded border border-stone-200 object-cover">
            @endif
            <x-admin.file name="featured_image" accept="image/*" :label="__('Featured image (optional)')" />
        </x-admin.card>

        <x-admin.card :title="__('admin.news.details')" icon="tag">
            <div class="space-y-5">
                <x-admin.select name="news_category_id" :label="__('Category')">
                    <option value="">{{ __('None') }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('news_category_id', $newsPost?->news_category_id) == $category->id)>{{ $category->name_en }}</option>
                    @endforeach
                </x-admin.select>
                <x-admin.input name="slug" icon="link" :label="__('Slug (optional)')" :hint="__('Auto-generated from the English title if left blank')" :value="old('slug', $newsPost?->slug)" />
                <x-admin.input name="author_name" :label="__('Author (optional)')" :placeholder="__('Writer\'s name')" :value="old('author_name', $newsPost?->author_name)" />
                <x-admin.input name="source" :label="__('Source (optional)')" :placeholder="__('e.g. newspaper name or website link')" :value="old('source', $newsPost?->source)" />
                <x-admin.input name="event_date" type="date" :label="__('Event date (optional)')" :value="old('event_date', $newsPost?->event_date?->toDateString())" />
            </div>
        </x-admin.card>
    </div>
</div>

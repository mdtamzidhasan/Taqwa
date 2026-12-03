<?php

namespace App\Actions\News;

use App\Models\NewsPost;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Content\HtmlSanitizer;
use App\Support\UniqueSlugGenerator;

class UpdateNewsPost
{
    public function __construct(private readonly HtmlSanitizer $sanitizer) {}

    public function handle(NewsPost $newsPost, array $data, User $editor): NewsPost
    {
        $old = $newsPost->only([
            'title_en', 'slug', 'news_category_id', 'is_featured',
        ]);

        $newsPost->fill([
            'news_category_id' => $data['news_category_id'] ?? null,
            'title_bn' => $data['title_bn'],
            'title_en' => $data['title_en'],
            'slug' => filled($data['slug'] ?? null)
                ? UniqueSlugGenerator::generate(NewsPost::class, $data['slug'], $newsPost->id)
                : $newsPost->slug,
            'excerpt_bn' => $data['excerpt_bn'] ?? null,
            'excerpt_en' => $data['excerpt_en'] ?? null,
            'body_bn' => $this->sanitizer->sanitize($data['body_bn']),
            'body_en' => $this->sanitizer->sanitize($data['body_en']),
            'author_name' => $data['author_name'] ?? null,
            'source' => $data['source'] ?? null,
            'event_date' => $data['event_date'] ?? null,
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'featured_image' => $data['featured_image'] ?? $newsPost->featured_image,
            'is_featured' => (bool) ($data['is_featured'] ?? false),
        ])->save();

        AuditLogger::log('news_post.updated', $newsPost, $editor->id, $old, $newsPost->only([
            'title_en', 'slug', 'news_category_id', 'is_featured',
        ]));

        return $newsPost;
    }
}

<?php

namespace App\Models;

use App\Concerns\HasLocalizedFields;
use App\Enums\ContentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class NewsPost extends Model
{
    use HasFactory, HasLocalizedFields, SoftDeletes;

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentStatus::Published)
            ->where('published_at', '<=', now());
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    protected $fillable = [
        'news_category_id',
        'title_bn',
        'title_en',
        'slug',
        'excerpt_bn',
        'excerpt_en',
        'body_bn',
        'body_en',
        'author_name',
        'source',
        'event_date',
        'seo_title',
        'seo_description',
        'featured_image',
        'status',
        'is_featured',
        'created_by',
        'submitted_by',
        'reviewed_by',
        'published_by',
        'submitted_at',
        'reviewed_at',
        'published_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => ContentStatus::class,
            'is_featured' => 'boolean',
            'event_date' => 'date',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function newsCategory(): BelongsTo
    {
        return $this->belongsTo(NewsCategory::class);
    }

    public function galleryImages(): MorphMany
    {
        return $this->morphMany(MediaFile::class, 'mediable');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function publishedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function reviewLogs(): MorphMany
    {
        return $this->morphMany(ContentReviewLog::class, 'reviewable');
    }
}

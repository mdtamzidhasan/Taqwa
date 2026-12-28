<?php

namespace App\Models;

use App\Concerns\HasLocalizedFields;
use App\Enums\ContentStatus;
use App\Support\YouTubeVideo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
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

    protected $fillable = [
        'youtube_url',
        'program_category_id',
        'donation_category_id',
        'title_bn',
        'title_en',
        'slug',
        'excerpt_bn',
        'excerpt_en',
        'body_bn',
        'body_en',
        'seo_title',
        'seo_description',
        'featured_image',
        'status',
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
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function programCategory(): BelongsTo
    {
        return $this->belongsTo(ProgramCategory::class);
    }

    public function scopeAcceptingDonations(Builder $query): Builder
    {
        return $query->whereHas('donationCategory', fn ($fund) => $fund->active());
    }

    public function getYoutubeVideoIdAttribute(): ?string
    {
        return YouTubeVideo::id($this->youtube_url);
    }

    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    public function donationCategory(): BelongsTo
    {
        return $this->belongsTo(DonationCategory::class);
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

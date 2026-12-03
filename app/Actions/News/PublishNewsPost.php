<?php

namespace App\Actions\News;

use App\Enums\ContentReviewAction;
use App\Enums\ContentStatus;
use App\Exceptions\NewsPostTransitionConflict;
use App\Models\ContentReviewLog;
use App\Models\NewsPost;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

class PublishNewsPost
{
    /**
     * Publish a story directly (skipping review) or republish one that was
     * previously archived.
     */
    public function handle(NewsPost $newsPost, User $publisher): NewsPost
    {
        return DB::transaction(function () use ($newsPost, $publisher) {
            /** @var NewsPost $locked */
            $locked = NewsPost::query()->whereKey($newsPost->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ContentStatus::Draft, ContentStatus::Archived], true)) {
                throw new NewsPostTransitionConflict;
            }

            $locked->forceFill([
                'status' => ContentStatus::Published,
                'published_by' => $publisher->id,
                'published_at' => now(),
            ])->save();

            ContentReviewLog::create([
                'reviewable_type' => NewsPost::class,
                'reviewable_id' => $locked->id,
                'reviewed_by' => $publisher->id,
                'action' => ContentReviewAction::Published,
            ]);

            AuditLogger::log('news_post.published', $locked, $publisher->id);

            return $locked;
        });
    }
}

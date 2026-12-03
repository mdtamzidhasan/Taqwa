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

class ApproveNewsPost
{
    /**
     * Approve a pending story and publish it immediately.
     */
    public function handle(NewsPost $newsPost, User $reviewer): NewsPost
    {
        return DB::transaction(function () use ($newsPost, $reviewer) {
            /** @var NewsPost $locked */
            $locked = NewsPost::query()->whereKey($newsPost->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ContentStatus::PendingReview) {
                throw new NewsPostTransitionConflict;
            }

            $locked->forceFill([
                'status' => ContentStatus::Published,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'published_by' => $reviewer->id,
                'published_at' => now(),
            ])->save();

            ContentReviewLog::create([
                'reviewable_type' => NewsPost::class,
                'reviewable_id' => $locked->id,
                'reviewed_by' => $reviewer->id,
                'action' => ContentReviewAction::Approved,
            ]);

            AuditLogger::log('news_post.approved', $locked, $reviewer->id);

            return $locked;
        });
    }
}

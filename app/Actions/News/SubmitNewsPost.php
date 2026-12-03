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

class SubmitNewsPost
{
    /**
     * Move a Draft/Rejected story into review. Runs inside a transaction
     * with a row lock so two admins can't race a status transition.
     */
    public function handle(NewsPost $newsPost, User $submitter): NewsPost
    {
        return DB::transaction(function () use ($newsPost, $submitter) {
            /** @var NewsPost $locked */
            $locked = NewsPost::query()->whereKey($newsPost->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, [ContentStatus::Draft, ContentStatus::Rejected], true)) {
                throw new NewsPostTransitionConflict;
            }

            $locked->forceFill([
                'status' => ContentStatus::PendingReview,
                'submitted_by' => $submitter->id,
                'submitted_at' => now(),
                'rejection_reason' => null,
            ])->save();

            ContentReviewLog::create([
                'reviewable_type' => NewsPost::class,
                'reviewable_id' => $locked->id,
                'reviewed_by' => $submitter->id,
                'action' => ContentReviewAction::Submitted,
            ]);

            AuditLogger::log('news_post.submitted', $locked, $submitter->id);

            return $locked;
        });
    }
}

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

class RejectNewsPost
{
    public function handle(NewsPost $newsPost, User $reviewer, string $reason): NewsPost
    {
        return DB::transaction(function () use ($newsPost, $reviewer, $reason) {
            /** @var NewsPost $locked */
            $locked = NewsPost::query()->whereKey($newsPost->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ContentStatus::PendingReview) {
                throw new NewsPostTransitionConflict;
            }

            $locked->forceFill([
                'status' => ContentStatus::Rejected,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ])->save();

            ContentReviewLog::create([
                'reviewable_type' => NewsPost::class,
                'reviewable_id' => $locked->id,
                'reviewed_by' => $reviewer->id,
                'action' => ContentReviewAction::Rejected,
                'note' => $reason,
            ]);

            AuditLogger::log('news_post.rejected', $locked, $reviewer->id, [], ['rejection_reason' => $reason]);

            return $locked;
        });
    }
}

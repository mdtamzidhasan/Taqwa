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

class ArchiveNewsPost
{
    public function handle(NewsPost $newsPost, User $archiver): NewsPost
    {
        return DB::transaction(function () use ($newsPost, $archiver) {
            /** @var NewsPost $locked */
            $locked = NewsPost::query()->whereKey($newsPost->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== ContentStatus::Published) {
                throw new NewsPostTransitionConflict;
            }

            $locked->forceFill([
                'status' => ContentStatus::Archived,
            ])->save();

            ContentReviewLog::create([
                'reviewable_type' => NewsPost::class,
                'reviewable_id' => $locked->id,
                'reviewed_by' => $archiver->id,
                'action' => ContentReviewAction::Archived,
            ]);

            AuditLogger::log('news_post.archived', $locked, $archiver->id);

            return $locked;
        });
    }
}

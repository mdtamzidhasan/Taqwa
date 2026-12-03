<?php

namespace App\Policies;

use App\Enums\ContentStatus;
use App\Models\NewsPost;
use App\Models\User;

class NewsPostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('news.view');
    }

    public function view(User $user, NewsPost $newsPost): bool
    {
        return $user->can('news.view');
    }

    public function create(User $user): bool
    {
        return $user->can('news.create');
    }

    public function update(User $user, NewsPost $newsPost): bool
    {
        return $user->can('news.update') && in_array($newsPost->status, [
            ContentStatus::Draft,
            ContentStatus::Rejected,
            ContentStatus::Published,
        ], true);
    }

    public function submit(User $user, NewsPost $newsPost): bool
    {
        return $user->can('news.submit') && in_array($newsPost->status, [
            ContentStatus::Draft,
            ContentStatus::Rejected,
        ], true);
    }

    public function approve(User $user, NewsPost $newsPost): bool
    {
        return $user->can('news.approve') && $newsPost->status === ContentStatus::PendingReview;
    }

    public function reject(User $user, NewsPost $newsPost): bool
    {
        return $user->can('news.approve') && $newsPost->status === ContentStatus::PendingReview;
    }

    public function publish(User $user, NewsPost $newsPost): bool
    {
        return $user->can('news.publish') && in_array($newsPost->status, [
            ContentStatus::Draft,
            ContentStatus::Archived,
        ], true);
    }

    public function archive(User $user, NewsPost $newsPost): bool
    {
        return $user->can('news.archive') && $newsPost->status === ContentStatus::Published;
    }
}

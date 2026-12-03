<?php

namespace App\Policies;

use App\Enums\MemberApplicationStatus;
use App\Models\MemberApplication;
use App\Models\User;

class MemberApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('member-application.view');
    }

    public function view(User $user, MemberApplication $memberApplication): bool
    {
        return $user->can('member-application.view');
    }

    public function review(User $user, MemberApplication $memberApplication): bool
    {
        return $user->can('member-application.review') && $this->isReviewable($memberApplication);
    }

    public function approve(User $user, MemberApplication $memberApplication): bool
    {
        return $user->can('member-application.approve') && $this->isReviewable($memberApplication);
    }

    public function reject(User $user, MemberApplication $memberApplication): bool
    {
        return $user->can('member-application.reject') && $this->isReviewable($memberApplication);
    }

    protected function isReviewable(MemberApplication $memberApplication): bool
    {
        return in_array($memberApplication->status, [
            MemberApplicationStatus::Pending,
            MemberApplicationStatus::UnderReview,
        ], true);
    }
}

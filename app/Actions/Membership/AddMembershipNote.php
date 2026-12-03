<?php

namespace App\Actions\Membership;

use App\Enums\MemberApplicationStatus;
use App\Enums\MembershipReviewAction;
use App\Models\MemberApplication;
use App\Models\MembershipReviewLog;
use App\Models\User;

class AddMembershipNote
{
    /**
     * Attach an internal review note to an application, marking it under review.
     */
    public function handle(MemberApplication $application, User $reviewer, string $note): MembershipReviewLog
    {
        if ($application->status === MemberApplicationStatus::Pending) {
            $application->update(['status' => MemberApplicationStatus::UnderReview]);
        }

        return MembershipReviewLog::create([
            'member_application_id' => $application->id,
            'reviewed_by' => $reviewer->id,
            'action' => MembershipReviewAction::Note,
            'note' => $note,
        ]);
    }
}

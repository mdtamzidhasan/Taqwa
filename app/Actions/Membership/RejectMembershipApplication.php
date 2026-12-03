<?php

namespace App\Actions\Membership;

use App\Enums\MemberApplicationStatus;
use App\Enums\MembershipReviewAction;
use App\Exceptions\MembershipApplicationAlreadyProcessed;
use App\Models\MemberApplication;
use App\Models\MembershipReviewLog;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Support\Facades\DB;

class RejectMembershipApplication
{
    /**
     * Reject a membership application. Runs inside a transaction with a row
     * lock so a reject cannot race an in-flight approval.
     */
    public function handle(MemberApplication $application, User $reviewer, string $reason): MemberApplication
    {
        return DB::transaction(function () use ($application, $reviewer, $reason) {
            /** @var MemberApplication $locked */
            $locked = MemberApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [MemberApplicationStatus::Pending, MemberApplicationStatus::UnderReview], true)) {
                throw new MembershipApplicationAlreadyProcessed;
            }

            $locked->forceFill([
                'status' => MemberApplicationStatus::Rejected,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'rejection_reason' => $reason,
            ])->save();

            MembershipReviewLog::create([
                'member_application_id' => $locked->id,
                'reviewed_by' => $reviewer->id,
                'action' => MembershipReviewAction::Rejected,
                'note' => $reason,
            ]);

            AuditLogger::log('membership_application.rejected', $locked, $reviewer->id, [], [
                'rejection_reason' => $reason,
            ]);

            return $locked;
        });
    }
}

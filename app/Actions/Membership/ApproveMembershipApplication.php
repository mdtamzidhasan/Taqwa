<?php

namespace App\Actions\Membership;

use App\Enums\MemberApplicationStatus;
use App\Enums\MembershipReviewAction;
use App\Enums\MemberType;
use App\Enums\UserStatus;
use App\Exceptions\MembershipApplicationAlreadyProcessed;
use App\Exceptions\MembershipApplicationConflict;
use App\Models\MemberApplication;
use App\Models\MemberProfile;
use App\Models\MembershipReviewLog;
use App\Models\User;
use App\Notifications\MembershipApplicationApproved;
use App\Services\Audit\AuditLogger;
use App\Support\SequentialCodeGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ApproveMembershipApplication
{
    /**
     * Approve a membership application, creating the member's User account.
     *
     * Runs inside a transaction with a row lock on the application to prevent
     * two reviewers from approving the same application concurrently. Without
     * $contributionStart a monthly donor pays from the month they join; without
     * $type it is suggested by the application.
     */
    public function handle(MemberApplication $application, User $reviewer, ?MemberType $type = null, ?CarbonImmutable $contributionStart = null): User
    {
        $user = DB::transaction(function () use ($application, $reviewer, $type, $contributionStart) {
            /** @var MemberApplication $locked */
            $locked = MemberApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, [MemberApplicationStatus::Pending, MemberApplicationStatus::UnderReview], true)) {
                throw new MembershipApplicationAlreadyProcessed;
            }

            if (User::withTrashed()->where('phone', $locked->phone)->exists()) {
                throw new MembershipApplicationConflict('An account already exists with this phone number.');
            }

            if (filled($locked->email) && User::withTrashed()->where('email', $locked->email)->exists()) {
                throw new MembershipApplicationConflict('An account already exists with this email address.');
            }

            $memberCode = SequentialCodeGenerator::generate(
                User::class,
                'TWF',
                'member_code',
                fn ($query) => $query->whereNotNull('member_code')->whereYear('created_at', now()->year),
            );

            $type ??= $locked->suggestedMemberType();
            $user = User::create([
                'member_code' => $memberCode,
                'name' => $locked->full_name_en,
                'phone' => $locked->phone,
                'email' => $locked->email,
                'password' => $locked->password,
                'status' => UserStatus::Active,
                'preferred_locale' => $locked->preferred_locale,
                'approved_at' => now(),
                'member_type' => $type,
                'contribution_starts_on' => $type === MemberType::Monthly ? $contributionStart : null,
            ]);

            $user->assignRole('Member');

            MemberProfile::create([
                'user_id' => $user->id,
                'full_name_bn' => $locked->full_name_bn,
                'date_of_birth' => $locked->date_of_birth,
                'gender' => $locked->gender,
                'occupation' => $locked->occupation,
                'present_address' => $locked->present_address,
                'permanent_address' => $locked->permanent_address,
                'emergency_contact_name' => $locked->emergency_contact_name,
                'emergency_contact_phone' => $locked->emergency_contact_phone,
                'identity_document_type' => $locked->identity_document_type,
                'identity_document_number' => $locked->identity_document_number,
            ]);

            $locked->forceFill([
                'password' => null,
                'status' => MemberApplicationStatus::Approved,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'created_user_id' => $user->id,
            ])->save();

            MembershipReviewLog::create([
                'member_application_id' => $locked->id,
                'reviewed_by' => $reviewer->id,
                'action' => MembershipReviewAction::Approved,
            ]);

            AuditLogger::log('membership_application.approved', $locked, $reviewer->id, [], [
                'member_code' => $memberCode,
                'created_user_id' => $user->id,
                'member_type' => $type->value,
                'contribution_starts_on' => $user->isMonthlyDonor() ? $user->contributionStartMonth()->format('Y-m') : null,
            ]);

            return $user;
        });

        $this->notify($user);

        return $user;
    }

    /**
     * Send the approval notification without letting delivery failures affect
     * an already-completed approval.
     */
    protected function notify(User $user): void
    {
        try {
            $user->notify(new MembershipApplicationApproved($user->member_code));
        } catch (Throwable $exception) {
            Log::warning('Membership approval notification could not be dispatched.', [
                'user_id' => $user->id,
                'exception' => $exception->getMessage(),
            ]);
        }
    }
}

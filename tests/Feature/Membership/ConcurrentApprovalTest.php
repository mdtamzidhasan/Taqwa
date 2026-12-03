<?php

namespace Tests\Feature\Membership;

use App\Actions\Membership\ApproveMembershipApplication;
use App\Enums\MemberApplicationStatus;
use App\Exceptions\MembershipApplicationAlreadyProcessed;
use App\Models\MemberApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ConcurrentApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_action_layer_rejects_a_second_concurrent_approval_of_the_same_application(): void
    {
        Notification::fake();

        Role::findOrCreate('Member', 'web');
        $reviewer = User::factory()->create();
        $application = MemberApplication::factory()->create(['status' => MemberApplicationStatus::Pending]);

        $action = new ApproveMembershipApplication;

        $action->handle($application, $reviewer);

        $this->expectException(MembershipApplicationAlreadyProcessed::class);

        $action->handle($application->fresh(), $reviewer);
    }
}

<?php

namespace Tests\Feature\Membership;

use App\Enums\MemberApplicationStatus;
use App\Models\MemberApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembershipStatusLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_can_be_checked_with_correct_application_number_and_phone(): void
    {
        $application = MemberApplication::factory()->create([
            'phone' => '01712345678',
            'status' => MemberApplicationStatus::Pending,
        ]);

        $response = $this->post('/membership-status', [
            'application_number' => $application->application_number,
            'phone' => '01712345678',
        ]);

        $response->assertOk();
        $response->assertSee($application->application_number);
    }

    public function test_status_lookup_does_not_expose_private_information(): void
    {
        $application = MemberApplication::factory()->create([
            'phone' => '01712345678',
            'email' => 'private@example.com',
            'present_address' => 'Secret Address 123',
        ]);

        $response = $this->post('/membership-status', [
            'application_number' => $application->application_number,
            'phone' => '01712345678',
        ]);

        $response->assertOk();
        $response->assertDontSee('private@example.com');
        $response->assertDontSee('Secret Address 123');
    }

    public function test_rejection_reason_is_only_shown_when_rejected(): void
    {
        $pending = MemberApplication::factory()->create([
            'phone' => '01712345678',
            'status' => MemberApplicationStatus::Pending,
            'rejection_reason' => null,
        ]);

        $response = $this->post('/membership-status', [
            'application_number' => $pending->application_number,
            'phone' => '01712345678',
        ]);

        $response->assertDontSee('Reason:');

        $rejected = MemberApplication::factory()->create([
            'phone' => '01799999999',
            'status' => MemberApplicationStatus::Rejected,
            'rejection_reason' => 'Incomplete documentation provided.',
        ]);

        $response = $this->post('/membership-status', [
            'application_number' => $rejected->application_number,
            'phone' => '01799999999',
        ]);

        $response->assertSee('Incomplete documentation provided.');
    }

    public function test_lookup_with_wrong_phone_finds_nothing(): void
    {
        $application = MemberApplication::factory()->create([
            'phone' => '01712345678',
        ]);

        $response = $this->post('/membership-status', [
            'application_number' => $application->application_number,
            'phone' => '01799999999',
        ]);

        $response->assertOk();
        $response->assertDontSee($application->application_number);
    }
}

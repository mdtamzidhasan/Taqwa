<?php

namespace Tests\Feature\Membership;

use App\Enums\MemberApplicationStatus;
use App\Models\MemberApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembershipStatusLookupTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_can_be_checked_with_correct_phone_and_date_of_birth(): void
    {
        $application = MemberApplication::factory()->create([
            'date_of_birth' => '1995-05-20',
            'phone' => '01712345678',
            'status' => MemberApplicationStatus::Pending,
        ]);

        $response = $this->post('/membership-status', [
            'date_of_birth' => '1995-05-20',
            'phone' => '01712345678',
        ]);

        $response->assertOk();
        $response->assertSee($application->application_number);
    }

    public function test_status_lookup_does_not_expose_private_information(): void
    {
        $application = MemberApplication::factory()->create([
            'date_of_birth' => '1995-05-20',
            'phone' => '01712345678',
            'email' => 'private@example.com',
            'present_address' => 'Secret Address 123',
        ]);

        $response = $this->post('/membership-status', [
            'date_of_birth' => '1995-05-20',
            'phone' => '01712345678',
        ]);

        $response->assertOk();
        $response->assertDontSee('private@example.com');
        $response->assertDontSee('Secret Address 123');
    }

    public function test_rejection_reason_is_only_shown_when_rejected(): void
    {
        $pending = MemberApplication::factory()->create([
            'date_of_birth' => '1995-05-20',
            'phone' => '01712345678',
            'status' => MemberApplicationStatus::Pending,
            'rejection_reason' => null,
        ]);

        $response = $this->post('/membership-status', [
            'date_of_birth' => '1995-05-20',
            'phone' => '01712345678',
        ]);

        $response->assertDontSee('Reason:');

        $rejected = MemberApplication::factory()->create([
            'date_of_birth' => '1995-05-20',
            'phone' => '01799999999',
            'status' => MemberApplicationStatus::Rejected,
            'rejection_reason' => 'Incomplete documentation provided.',
        ]);

        $response = $this->post('/membership-status', [
            'date_of_birth' => '1995-05-20',
            'phone' => '01799999999',
        ]);

        $response->assertSee('Incomplete documentation provided.');
    }

    public function test_lookup_with_wrong_phone_finds_nothing(): void
    {
        $application = MemberApplication::factory()->create([
            'date_of_birth' => '1995-05-20',
            'phone' => '01712345678',
        ]);

        $response = $this->post('/membership-status', [
            'date_of_birth' => '1995-05-20',
            'phone' => '01799999999',
        ]);

        $response->assertOk();
        $response->assertDontSee($application->application_number);
    }

    public function test_page_asks_only_for_phone_and_date_of_birth(): void
    {
        $this->get('/membership-status')->assertOk()
            ->assertSee('name="phone"', false)
            ->assertSee('name="date_of_birth"', false)
            ->assertDontSee('name="application_number"', false);

        $this->post('/membership-status', ['phone' => '01712345678'])->assertSessionHasErrors('date_of_birth');
    }

    public function test_lookup_with_wrong_date_of_birth_finds_nothing(): void
    {
        $application = MemberApplication::factory()->create(['phone' => '01712345678', 'date_of_birth' => '1995-05-20']);

        $this->post('/membership-status', ['phone' => '01712345678', 'date_of_birth' => '1995-05-21'])
            ->assertOk()->assertViewHas('notFound', true)->assertDontSee($application->application_number);
    }

    public function test_newest_application_is_shown_after_applying_again(): void
    {
        $details = ['phone' => '01712345678', 'date_of_birth' => '1995-05-20'];
        MemberApplication::factory()->create($details + ['status' => MemberApplicationStatus::Rejected, 'rejection_reason' => 'Old reason']);
        $new = MemberApplication::factory()->create($details + ['status' => MemberApplicationStatus::Pending]);

        $this->post('/membership-status', ['phone' => '+8801712345678', 'date_of_birth' => '1995-05-20'])
            ->assertSee($new->application_number)->assertDontSee('Old reason');
    }

    public function test_guessing_a_date_of_birth_is_limited_per_phone_even_from_different_addresses(): void
    {
        foreach (range(1, 10) as $day) {
            $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.$day"])
                ->post('/membership-status', ['phone' => '01712345678', 'date_of_birth' => sprintf('1995-05-%02d', $day)])->assertOk();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99']);
        $this->post('/membership-status', ['phone' => '+8801712345678', 'date_of_birth' => '1995-05-20'])->assertTooManyRequests();
        $this->post('/membership-status', ['phone' => '01812345678', 'date_of_birth' => '1995-05-20'])->assertOk();
    }
}

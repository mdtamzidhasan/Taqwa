<?php

namespace Tests\Feature\Membership;

use App\Enums\MemberApplicationStatus;
use App\Models\MemberApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SubmitMembershipApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Karim Rahman',
            'phone' => '01712345678',
            'email' => 'karim@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'date_of_birth' => now()->subYears(25)->format('Y-m-d'),
            'occupation' => 'Teacher',
            'present_address' => 'House 1, Road 2, Dhaka',
            'permanent_address' => 'Village X, District Y',
            'reason_for_joining' => 'I want to help the community.',
            'preferred_locale' => 'bn',
            'agreement' => '1',
            'website' => '',
            'form_rendered_at' => Crypt::encryptString((string) now()->subSeconds(5)->timestamp),
        ], $overrides);
    }

    public function test_successful_application_submission(): void
    {
        $response = $this->post('/become-a-member', $this->validPayload());

        $application = MemberApplication::first();

        $this->assertNotNull($application);
        $response->assertRedirect(route('membership.success', $application->application_number));
        $this->assertSame(MemberApplicationStatus::Pending, $application->status);
        $this->assertSame('01712345678', $application->phone);
        $this->assertNotNull($application->application_number);
    }

    public function test_phone_number_formats_are_normalized(): void
    {
        $this->post('/become-a-member', $this->validPayload(['phone' => '+8801712345678']));

        $this->assertDatabaseHas('member_applications', [
            'phone' => '01712345678',
        ]);
    }

    public function test_password_is_hashed_and_never_stored_in_plaintext(): void
    {
        $this->post('/become-a-member', $this->validPayload(['password' => 'super-secret-1', 'password_confirmation' => 'super-secret-1']));

        $application = MemberApplication::first();

        $this->assertNotSame('super-secret-1', $application->getRawOriginal('password'));
        $this->assertTrue(Hash::check('super-secret-1', $application->getRawOriginal('password')));
    }

    public function test_duplicate_pending_application_with_same_phone_is_rejected(): void
    {
        MemberApplication::factory()->create([
            'phone' => '01712345678',
            'status' => MemberApplicationStatus::Pending,
        ]);

        $response = $this->post('/become-a-member', $this->validPayload(['phone' => '01712345678', 'email' => 'someone-else@example.com']));

        $response->assertSessionHasErrors('phone');
        $this->assertSame(1, MemberApplication::count());
    }

    public function test_application_using_an_existing_users_phone_is_rejected(): void
    {
        User::factory()->create(['phone' => '01712345678']);

        $response = $this->post('/become-a-member', $this->validPayload(['phone' => '01712345678']));

        $response->assertSessionHasErrors('phone');
        $this->assertSame(0, MemberApplication::count());
    }

    public function test_application_using_an_existing_users_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'karim@example.com']);

        $response = $this->post('/become-a-member', $this->validPayload(['email' => 'karim@example.com']));

        $response->assertSessionHasErrors('email');
        $this->assertSame(0, MemberApplication::count());
    }

    public function test_honeypot_field_blocks_submission(): void
    {
        $response = $this->post('/become-a-member', $this->validPayload(['website' => 'https://spam.example']));

        $response->assertSessionHasErrors();
        $this->assertSame(0, MemberApplication::count());
    }

    public function test_submission_too_fast_is_blocked(): void
    {
        $response = $this->post('/become-a-member', $this->validPayload([
            'form_rendered_at' => Crypt::encryptString((string) now()->timestamp),
        ]));

        $response->assertSessionHasErrors();
        $this->assertSame(0, MemberApplication::count());
    }

    public function test_applicant_under_eighteen_is_rejected(): void
    {
        $response = $this->post('/become-a-member', $this->validPayload([
            'date_of_birth' => now()->subYears(16)->format('Y-m-d'),
        ]));

        $response->assertSessionHasErrors('date_of_birth');
    }
}

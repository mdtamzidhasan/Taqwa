<?php

namespace Tests\Feature\Public;

use App\Enums\DonationStatus;
use App\Models\DonationCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class DonationFormTest extends TestCase
{
    use RefreshDatabase;

    protected function category(array $overrides = []): DonationCategory
    {
        return DonationCategory::factory()->create(array_merge([
            'is_active' => true,
            'accepts_public_donations' => true,
            'minimum_amount' => 100,
        ], $overrides));
    }

    protected function validPayload(DonationCategory $category, array $overrides = []): array
    {
        return array_merge([
            'donation_category_id' => $category->id,
            'donor_name' => 'Karim Ahmed',
            'donor_phone' => '01712345678',
            'donor_email' => 'karim@example.com',
            'amount' => 500,
            'website' => '',
            'form_rendered_at' => Crypt::encryptString((string) now()->subSeconds(10)->timestamp),
        ], $overrides);
    }

    public function test_valid_submission_creates_a_donation_and_completes_payment(): void
    {
        $category = $this->category();

        $response = $this->post(route('donations.store'), $this->validPayload($category));

        $response->assertRedirect();
        $this->assertDatabaseHas('donations', [
            'donor_name' => 'Karim Ahmed',
            'donation_category_id' => $category->id,
            'status' => DonationStatus::Paid->value,
        ]);
    }

    public function test_donation_creation_populates_all_provided_fields_including_address(): void
    {
        $category = $this->category();

        $this->post(route('donations.store'), $this->validPayload($category, [
            'donor_address' => '123 Green Road, Dhaka',
            'donor_message' => 'Keep up the good work.',
            'is_anonymous' => '1',
        ]));

        $this->assertDatabaseHas('donations', [
            'donor_name' => 'Karim Ahmed',
            'donor_address' => '123 Green Road, Dhaka',
            'donor_message' => 'Keep up the good work.',
            'is_anonymous' => 1,
        ]);
    }

    public function test_donor_name_and_phone_are_required(): void
    {
        $category = $this->category();

        $response = $this->post(route('donations.store'), $this->validPayload($category, [
            'donor_name' => '',
            'donor_phone' => '',
        ]));

        $response->assertSessionHasErrors(['donor_name', 'donor_phone']);
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_amount_below_the_fund_minimum_is_rejected(): void
    {
        $category = $this->category(['minimum_amount' => 1000]);

        $response = $this->post(route('donations.store'), $this->validPayload($category, ['amount' => 50]));

        $response->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_invalid_phone_number_is_rejected(): void
    {
        $category = $this->category();

        $response = $this->post(route('donations.store'), $this->validPayload($category, ['donor_phone' => '12345']));

        $response->assertSessionHasErrors('donor_phone');
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_inactive_category_cannot_receive_public_donations(): void
    {
        $category = $this->category(['is_active' => false]);

        $response = $this->post(route('donations.store'), $this->validPayload($category));

        $response->assertSessionHasErrors('donation_category_id');
        $this->assertDatabaseCount('donations', 0);
    }
}

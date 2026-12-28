<?php

namespace Tests\Feature\Public;

use App\Enums\DonationStatus;
use App\Models\DonationCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class QuickDonationFormTest extends TestCase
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
            'contact' => 'donor@example.com',
            'amount' => 500,
            'website' => '',
            'form_rendered_at' => Crypt::encryptString((string) now()->subSeconds(10)->timestamp),
        ], $overrides);
    }

    public function test_valid_submission_with_email_starts_payment_and_redirects_to_the_outcome(): void
    {
        $category = $this->category();

        $response = $this->post(route('donations.quick-store'), $this->validPayload($category, ['contact' => 'donor@example.com']));

        $response->assertRedirect();
        $this->assertStringContainsString('/donate/outcome/', $response->headers->get('Location'));
        $this->assertStringContainsString('signature=', $response->headers->get('Location'));
        $this->assertDatabaseHas('donations', [
            'donation_category_id' => $category->id,
            'donor_email' => 'donor@example.com',
            'donor_phone' => null,
            'status' => DonationStatus::Paid->value,
        ]);
    }

    public function test_valid_submission_with_phone_number_starts_payment(): void
    {
        $category = $this->category();

        $response = $this->post(route('donations.quick-store'), $this->validPayload($category, ['contact' => '01712345678']));

        $response->assertRedirect();
        $this->assertDatabaseHas('donations', [
            'donation_category_id' => $category->id,
            'donor_phone' => '01712345678',
            'donor_email' => null,
            'status' => DonationStatus::Paid->value,
        ]);
    }

    public function test_contact_field_is_required(): void
    {
        $category = $this->category();

        $response = $this->post(route('donations.quick-store'), $this->validPayload($category, ['contact' => '']));

        $response->assertSessionHasErrors('contact');
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_contact_field_rejects_a_value_that_is_neither_an_email_nor_a_phone_number(): void
    {
        $category = $this->category();

        $response = $this->post(route('donations.quick-store'), $this->validPayload($category, ['contact' => 'not-a-contact-method']));

        $response->assertSessionHasErrors('contact');
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_amount_is_required(): void
    {
        $category = $this->category();

        $response = $this->post(route('donations.quick-store'), $this->validPayload($category, ['amount' => '']));

        $response->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_amount_below_the_fund_minimum_is_rejected(): void
    {
        $category = $this->category(['minimum_amount' => 1000]);

        $response = $this->post(route('donations.quick-store'), $this->validPayload($category, ['amount' => 50]));

        $response->assertSessionHasErrors('amount');
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_filling_the_honeypot_field_rejects_the_submission(): void
    {
        $category = $this->category();

        $response = $this->post(route('donations.quick-store'), $this->validPayload($category, ['website' => 'http://spam.example']));

        $response->assertSessionHasErrors('website');
        $this->assertDatabaseCount('donations', 0);
    }

    public function test_navbar_donate_button_still_points_to_the_full_donation_page(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee(route('donations.create'), false);
    }
}

<?php

namespace Database\Factories;

use App\Enums\DonationSource;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Models\DonationCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Donation>
 */
class DonationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'donation_number' => 'DON-'.strtoupper(Str::random(10)),
            'user_id' => null,
            'donation_category_id' => DonationCategory::factory(),
            'donor_name' => fake()->name(),
            'donor_phone' => '01'.fake()->numberBetween(3, 9).fake()->numerify('########'),
            'donor_email' => fake()->safeEmail(),
            'donor_address' => fake()->address(),
            'donor_message' => fake()->optional()->sentence(),
            'amount' => fake()->randomElement([500, 1000, 2000, 5000]),
            'currency' => 'BDT',
            'source' => DonationSource::Public,
            'donation_month' => null,
            'donation_year' => null,
            'is_anonymous' => false,
            'status' => DonationStatus::Pending,
            'paid_at' => null,
            'payment_method' => null,
            'metadata' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => DonationStatus::Paid,
            'paid_at' => now(),
            'payment_method' => 'bkash',
        ]);
    }

    public function member(): static
    {
        return $this->state(fn (array $attributes) => [
            'source' => DonationSource::Member,
            'donation_month' => now()->month,
            'donation_year' => now()->year,
        ]);
    }
}

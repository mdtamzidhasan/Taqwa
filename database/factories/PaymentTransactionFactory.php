<?php

namespace Database\Factories;

use App\Enums\PaymentGateway;
use App\Enums\PaymentIntent;
use App\Enums\PaymentTransactionStatus;
use App\Models\Donation;
use App\Models\PaymentTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PaymentTransaction>
 */
class PaymentTransactionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'donation_id' => Donation::factory(),
            'gateway' => PaymentGateway::Bkash,
            'merchant_invoice_number' => 'INV-'.strtoupper(Str::random(10)),
            'gateway_payment_id' => strtoupper(Str::random(12)),
            'transaction_id' => strtoupper(Str::random(10)),
            'payer_reference' => fake()->numerify('##########'),
            'customer_mobile' => '01'.fake()->numberBetween(3, 9).fake()->numerify('########'),
            'amount' => fake()->randomElement([500, 1000, 2000, 5000]),
            'currency' => 'BDT',
            'intent' => PaymentIntent::Payment,
            'status' => PaymentTransactionStatus::Initiated,
            'failure_code' => null,
            'failure_message' => null,
            'initiated_at' => now(),
            'completed_at' => null,
            'request_payload' => null,
            'response_payload' => null,
            'callback_payload' => null,
            'verification_payload' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => PaymentTransactionStatus::Completed,
            'completed_at' => now(),
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\Donation;
use App\Models\DonationReceipt;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DonationReceipt>
 */
class DonationReceiptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'donation_id' => Donation::factory(),
            'receipt_number' => 'RCPT-'.strtoupper(Str::random(10)),
            'issued_at' => now(),
            'pdf_path' => null,
            'generated_by' => null,
        ];
    }
}

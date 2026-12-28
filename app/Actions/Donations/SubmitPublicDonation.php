<?php

namespace App\Actions\Donations;

use App\Enums\DonationSource;
use App\Enums\DonationStatus;
use App\Models\Donation;
use App\Support\SequentialCodeGenerator;

class SubmitPublicDonation
{
    /**
     * Create a pending donation pledge from validated public donation form input.
     *
     * This records the donor's intent only — hosted payment processing is
     * wired up separately and is out of scope here.
     */
    public function handle(array $data): Donation
    {
        return Donation::create([
            'donation_number' => $this->generateDonationNumber(),
            'user_id' => $data['user_id'] ?? null,
            'donation_category_id' => $data['donation_category_id'],
            'program_id' => $data['program_id'] ?? null,
            'program_title_bn' => $data['program_title_bn'] ?? null,
            'program_title_en' => $data['program_title_en'] ?? null,
            'donor_name' => $data['donor_name'],
            'donor_phone' => $data['donor_phone'] ?? null,
            'donor_email' => $data['donor_email'] ?? null,
            'donor_address' => $data['donor_address'] ?? null,
            'donor_message' => $data['donor_message'] ?? null,
            'amount' => $data['amount'],
            'currency' => 'BDT',
            'source' => $data['source'] ?? DonationSource::Public,
            'donation_month' => $data['donation_month'] ?? null,
            'donation_year' => $data['donation_year'] ?? null,
            'is_anonymous' => (bool) ($data['is_anonymous'] ?? false),
            'status' => DonationStatus::Pending,
        ]);
    }

    protected function generateDonationNumber(): string
    {
        return SequentialCodeGenerator::generate(
            Donation::class,
            'DON',
            'donation_number',
            fn ($query) => $query->whereYear('created_at', now()->year),
        );
    }
}

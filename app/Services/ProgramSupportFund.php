<?php

namespace App\Services;

use App\Enums\DonationCategoryType;
use App\Models\DonationCategory;

class ProgramSupportFund
{
    public static function get(): DonationCategory
    {
        return DonationCategory::firstOrCreate(['slug' => 'program-support'], [
            'name_bn' => 'কর্মসূচিতে সহায়তা', 'name_en' => 'Program Support',
            'category_type' => DonationCategoryType::Program, 'minimum_amount' => 1,
            'is_active' => true, 'accepts_public_donations' => false, 'is_featured' => false,
        ]);
    }
}

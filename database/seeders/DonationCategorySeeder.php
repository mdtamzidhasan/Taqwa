<?php

namespace Database\Seeders;

use App\Enums\DonationCategoryType;
use App\Models\DonationCategory;
use Illuminate\Database\Seeder;

class DonationCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name_bn' => 'সাধারণ তহবিল',
                'name_en' => 'General Fund',
                'slug' => 'general-fund',
                'category_type' => DonationCategoryType::General,
                'accepts_zakat' => false,
            ],
            [
                'name_bn' => 'যাকাত',
                'name_en' => 'Zakat',
                'slug' => 'zakat',
                'category_type' => DonationCategoryType::Zakat,
                'accepts_zakat' => true,
            ],
            [
                'name_bn' => 'সদকা',
                'name_en' => 'Sadaqah',
                'slug' => 'sadaqah',
                'category_type' => DonationCategoryType::Sadaqah,
                'accepts_zakat' => false,
            ],
            [
                'name_bn' => 'কুরবানি',
                'name_en' => 'Qurbani',
                'slug' => 'qurbani',
                'category_type' => DonationCategoryType::Qurbani,
                'accepts_zakat' => false,
            ],
            [
                'name_bn' => 'জরুরি ত্রাণ',
                'name_en' => 'Emergency Relief',
                'slug' => 'emergency-relief',
                'category_type' => DonationCategoryType::Emergency,
                'accepts_zakat' => false,
            ],
        ];

        foreach ($categories as $category) {
            DonationCategory::firstOrCreate(
                ['slug' => $category['slug']],
                [
                    ...$category,
                    'suggested_amounts' => [500, 1000, 2000, 5000],
                    'minimum_amount' => 100,
                    'is_active' => true,
                    'is_featured' => false,
                    'sort_order' => 0,
                    'accepts_public_donations' => true,
                ]
            );
        }
    }
}

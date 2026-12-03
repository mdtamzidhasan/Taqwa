<?php

namespace Database\Factories;

use App\Enums\DonationCategoryType;
use App\Models\DonationCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DonationCategory>
 */
class DonationCategoryFactory extends Factory
{
    public function definition(): array
    {
        $nameEn = fake()->unique()->words(3, true);

        return [
            'name_bn' => fake()->words(3, true),
            'name_en' => ucwords($nameEn),
            'slug' => Str::slug($nameEn),
            'short_description_bn' => fake()->sentence(),
            'short_description_en' => fake()->sentence(),
            'description_bn' => fake()->paragraph(),
            'description_en' => fake()->paragraph(),
            'featured_image' => null,
            'category_type' => fake()->randomElement(DonationCategoryType::cases()),
            'suggested_amounts' => [500, 1000, 2000, 5000],
            'minimum_amount' => 100,
            'is_active' => true,
            'is_featured' => false,
            'sort_order' => 0,
            'accepts_zakat' => false,
            'accepts_public_donations' => true,
        ];
    }
}

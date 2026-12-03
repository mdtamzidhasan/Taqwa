<?php

namespace Database\Factories;

use App\Models\ProgramCategory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProgramCategory>
 */
class ProgramCategoryFactory extends Factory
{
    public function definition(): array
    {
        $nameEn = fake()->unique()->words(2, true);

        return [
            'name_bn' => fake()->words(2, true),
            'name_en' => ucwords($nameEn),
            'slug' => Str::slug($nameEn),
            'sort_order' => 0,
        ];
    }
}

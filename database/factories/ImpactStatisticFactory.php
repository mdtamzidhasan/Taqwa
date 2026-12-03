<?php

namespace Database\Factories;

use App\Models\ImpactStatistic;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImpactStatistic>
 */
class ImpactStatisticFactory extends Factory
{
    public function definition(): array
    {
        return [
            'label_bn' => fake()->words(2, true),
            'label_en' => ucwords(fake()->words(2, true)),
            'value' => (string) fake()->numberBetween(100, 100000),
            'icon' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}

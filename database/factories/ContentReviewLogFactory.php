<?php

namespace Database\Factories;

use App\Enums\ContentReviewAction;
use App\Models\ContentReviewLog;
use App\Models\Program;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContentReviewLog>
 */
class ContentReviewLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reviewable_type' => Program::class,
            'reviewable_id' => fn () => Program::factory()->create()->id,
            'reviewed_by' => User::factory(),
            'action' => fake()->randomElement(ContentReviewAction::cases()),
            'note' => fake()->optional()->sentence(),
        ];
    }
}

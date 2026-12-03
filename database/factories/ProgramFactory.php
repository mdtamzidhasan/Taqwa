<?php

namespace Database\Factories;

use App\Enums\ContentStatus;
use App\Models\Program;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Program>
 */
class ProgramFactory extends Factory
{
    public function definition(): array
    {
        $titleEn = fake()->unique()->sentence(4);

        return [
            'program_category_id' => null,
            'donation_category_id' => null,
            'title_bn' => fake()->sentence(4),
            'title_en' => $titleEn,
            'slug' => Str::slug($titleEn),
            'excerpt_bn' => fake()->sentence(),
            'excerpt_en' => fake()->sentence(),
            'body_bn' => fake()->paragraphs(3, true),
            'body_en' => fake()->paragraphs(3, true),
            'seo_title' => null,
            'seo_description' => null,
            'featured_image' => null,
            'status' => ContentStatus::Draft,
            'created_by' => User::factory(),
            'submitted_by' => null,
            'reviewed_by' => null,
            'published_by' => null,
            'submitted_at' => null,
            'reviewed_at' => null,
            'published_at' => null,
            'rejection_reason' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ContentStatus::Published,
            'published_at' => now(),
        ]);
    }
}

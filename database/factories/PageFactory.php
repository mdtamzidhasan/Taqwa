<?php

namespace Database\Factories;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    public function definition(): array
    {
        $titleEn = fake()->unique()->sentence(3);

        return [
            'title_bn' => fake()->sentence(3),
            'title_en' => $titleEn,
            'slug' => Str::slug($titleEn),
            'body_bn' => fake()->paragraphs(3, true),
            'body_en' => fake()->paragraphs(3, true),
            'seo_title' => null,
            'seo_description' => null,
            'status' => PageStatus::Draft,
            'created_by' => null,
            'updated_by' => null,
        ];
    }
}

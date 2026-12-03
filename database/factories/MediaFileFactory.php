<?php

namespace Database\Factories;

use App\Enums\MediaType;
use App\Models\MediaFile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MediaFile>
 */
class MediaFileFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->slug(2).'.jpg';

        return [
            'mediable_type' => null,
            'mediable_id' => null,
            'disk' => 'public',
            'path' => 'media/'.$name,
            'original_name' => $name,
            'mime_type' => 'image/jpeg',
            'size' => fake()->numberBetween(10_000, 500_000),
            'type' => MediaType::Image,
            'uploaded_by' => null,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\MemberProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberProfile>
 */
class MemberProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'full_name_bn' => fake()->name(),
            'date_of_birth' => fake()->date('Y-m-d', '-18 years'),
            'gender' => fake()->randomElement(Gender::cases()),
            'occupation' => fake()->jobTitle(),
            'present_address' => fake()->address(),
            'permanent_address' => fake()->address(),
            'emergency_contact_name' => fake()->name(),
            'emergency_contact_phone' => '01'.fake()->numberBetween(3, 9).fake()->numerify('########'),
            'identity_document_type' => null,
            'identity_document_number' => null,
        ];
    }
}

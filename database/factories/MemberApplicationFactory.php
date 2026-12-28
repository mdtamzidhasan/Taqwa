<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\MemberApplicationStatus;
use App\Models\MemberApplication;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<MemberApplication>
 */
class MemberApplicationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'application_number' => 'APP-'.strtoupper(Str::random(10)),
            'full_name_bn' => fake()->name(),
            'full_name_en' => fake()->name(),
            'phone' => '01'.fake()->numberBetween(3, 9).fake()->unique()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            'password' => Hash::make('password'),
            'date_of_birth' => fake()->date('Y-m-d', '-18 years'),
            'gender' => fake()->randomElement(Gender::cases()),
            'occupation' => fake()->jobTitle(),
            'present_address' => fake()->address(),
            'permanent_address' => fake()->address(),
            'reason_for_joining' => fake()->paragraph(),
            'preferred_locale' => fake()->randomElement(['bn', 'en']),
            'preferred_contribution_amount' => fake()->randomElement([500, 1000, 2000]),
            'emergency_contact_name' => fake()->name(),
            'emergency_contact_phone' => '01'.fake()->numberBetween(3, 9).fake()->numerify('########'),
            'identity_document_type' => null,
            'identity_document_number' => null,
            'status' => MemberApplicationStatus::Pending,
            'submitted_at' => now(),
            'reviewed_by' => null,
            'reviewed_at' => null,
            'approval_note' => null,
            'rejection_reason' => null,
            'created_user_id' => null,
        ];
    }
}

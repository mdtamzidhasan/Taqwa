<?php

namespace Database\Factories;

use App\Enums\MembershipReviewAction;
use App\Models\MemberApplication;
use App\Models\MembershipReviewLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipReviewLog>
 */
class MembershipReviewLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'member_application_id' => MemberApplication::factory(),
            'reviewed_by' => User::factory(),
            'action' => fake()->randomElement(MembershipReviewAction::cases()),
            'note' => fake()->optional()->sentence(),
        ];
    }
}

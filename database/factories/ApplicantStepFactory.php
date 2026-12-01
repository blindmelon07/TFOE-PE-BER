<?php

namespace Database\Factories;

use App\Enums\InductionStep;
use App\Models\ApplicantStep;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApplicantStep>
 */
class ApplicantStepFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_id' => Member::factory(),
            'step' => InductionStep::Introduction,
            'completed_on' => now()->subMonth()->toDateString(),
        ];
    }
}

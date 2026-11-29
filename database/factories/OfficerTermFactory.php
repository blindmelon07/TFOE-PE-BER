<?php

namespace Database\Factories;

use App\Enums\OfficerPosition;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\OfficerTerm;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OfficerTerm>
 */
class OfficerTermFactory extends Factory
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
            'chapter_id' => Chapter::factory(),
            'position' => fake()->randomElement(OfficerPosition::cases()),
            'term_start' => now()->startOfYear()->toDateString(),
            'term_end' => now()->endOfYear()->toDateString(),
        ];
    }
}

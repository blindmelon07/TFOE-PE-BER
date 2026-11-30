<?php

namespace Database\Factories;

use App\Enums\JurisdictionLevel;
use App\Enums\MeetingType;
use App\Models\Chapter;
use App\Models\District;
use App\Models\Meeting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Meeting>
 */
class MeetingFactory extends Factory
{
    /**
     * A club meeting by default.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'level' => JurisdictionLevel::Club,
            'chapter_id' => Chapter::factory(),
            'district_id' => null,
            'type' => MeetingType::Regular,
            'title' => 'Regular meeting',
            'held_on' => now()->subWeek()->toDateString(),
            'starts_at' => '19:00',
            'location' => fake()->city(),
        ];
    }

    public function forDistrict(?District $district = null): static
    {
        return $this->state(fn (): array => [
            'level' => JurisdictionLevel::District,
            'chapter_id' => null,
            'district_id' => $district ?? District::factory(),
            'type' => MeetingType::Event,
            'title' => 'District assembly',
        ]);
    }

    public function forRegion(): static
    {
        return $this->state(fn (): array => [
            'level' => JurisdictionLevel::Region,
            'chapter_id' => null,
            'district_id' => null,
            'type' => MeetingType::Event,
            'title' => 'Regional convention',
        ]);
    }
}

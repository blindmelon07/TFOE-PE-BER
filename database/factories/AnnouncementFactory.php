<?php

namespace Database\Factories;

use App\Enums\JurisdictionLevel;
use App\Models\Announcement;
use App\Models\Chapter;
use App\Models\District;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    /**
     * A live club announcement by default.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'level' => JurisdictionLevel::Club,
            'chapter_id' => Chapter::factory(),
            'district_id' => null,
            'title' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'is_pinned' => false,
            'publish_at' => now()->subHour(),
            'expires_at' => null,
            'send_email' => false,
        ];
    }

    public function forDistrict(?District $district = null): static
    {
        return $this->state(fn (): array => [
            'level' => JurisdictionLevel::District,
            'chapter_id' => null,
            'district_id' => $district ?? District::factory(),
        ]);
    }

    public function forRegion(): static
    {
        return $this->state(fn (): array => [
            'level' => JurisdictionLevel::Region,
            'chapter_id' => null,
            'district_id' => null,
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (): array => ['publish_at' => now()->addDay()]);
    }

    public function expired(): static
    {
        return $this->state(fn (): array => ['publish_at' => now()->subWeek(), 'expires_at' => now()->subDay()]);
    }
}

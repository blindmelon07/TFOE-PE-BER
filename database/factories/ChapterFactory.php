<?php

namespace Database\Factories;

use App\Models\Chapter;
use App\Models\District;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Chapter>
 */
class ChapterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $city = fake()->unique()->city();

        return [
            'district_id' => District::factory(),
            'name' => "{$city} Chapter",
            'code' => strtoupper(fake()->unique()->bothify('CH-###??')),
            'location' => $city,
            'is_active' => true,
        ];
    }
}

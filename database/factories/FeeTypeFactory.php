<?php

namespace Database\Factories;

use App\Enums\FeeFrequency;
use App\Models\FeeType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeType>
 */
class FeeTypeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => ucfirst(fake()->unique()->word()).' '.fake()->word().' Fee',
            'code' => strtoupper(fake()->unique()->bothify('FEE-??##')),
            'description' => fake()->sentence(),
            'amount' => fake()->numberBetween(1, 20) * 10000,
            'frequency' => FeeFrequency::Monthly,
            'is_active' => true,
        ];
    }

    public function oneTime(): static
    {
        return $this->state(fn (): array => ['frequency' => FeeFrequency::OneTime]);
    }
}

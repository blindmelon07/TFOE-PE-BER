<?php

namespace Database\Factories;

use App\Enums\RegistrationStatus;
use App\Models\Chapter;
use App\Models\MemberRegistration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberRegistration>
 */
class MemberRegistrationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'chapter_id' => Chapter::factory(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'birthdate' => fake()->dateTimeBetween('-50 years', '-18 years')->format('Y-m-d'),
            'mobile' => '09'.fake()->numerify('#########'),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'my-own-password',
            'status' => RegistrationStatus::Pending,
        ];
    }
}

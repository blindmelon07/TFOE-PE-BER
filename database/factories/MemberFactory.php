<?php

namespace Database\Factories;

use App\Enums\CivilStatus;
use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'member_no' => 'MEM-'.fake()->unique()->numerify('######'),
            'chapter_id' => Chapter::factory(),
            'first_name' => fake()->firstName(),
            'middle_name' => fake()->lastName(),
            'last_name' => fake()->lastName(),
            'alias' => fake()->optional()->userName(),
            'batch_name' => 'Batch '.fake()->numberBetween(2010, 2026),
            'birthdate' => fake()->dateTimeBetween('-50 years', '-18 years')->format('Y-m-d'),
            'gender' => fake()->randomElement(Gender::cases()),
            'civil_status' => fake()->randomElement(CivilStatus::cases()),
            'address' => fake()->address(),
            'mobile' => '09'.fake()->numerify('#########'),
            'email' => fake()->unique()->safeEmail(),
            'initiated_at' => fake()->dateTimeBetween('-10 years')->format('Y-m-d'),
            'status' => MemberStatus::Active,
        ];
    }

    public function withStatus(MemberStatus $status): static
    {
        return $this->state(fn (): array => ['status' => $status]);
    }

    /**
     * Attach a portal user account with the Member role.
     */
    public function withUser(): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => User::factory()->state([
                'email' => $attributes['email'],
                'name' => "{$attributes['first_name']} {$attributes['last_name']}",
            ])->afterCreating(fn (User $user) => $user->assignRole(User::ROLE_MEMBER)),
        ]);
    }
}

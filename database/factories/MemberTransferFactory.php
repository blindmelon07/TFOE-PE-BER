<?php

namespace Database\Factories;

use App\Enums\TransferStatus;
use App\Models\Chapter;
use App\Models\Member;
use App\Models\MemberTransfer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MemberTransfer>
 */
class MemberTransferFactory extends Factory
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
            'from_chapter_id' => fn (array $attributes): int => Member::query()->withoutGlobalScopes()->findOrFail($attributes['member_id'])->chapter_id,
            'to_chapter_id' => Chapter::factory(),
            'status' => TransferStatus::Pending,
            'reason' => fake()->sentence(),
        ];
    }
}

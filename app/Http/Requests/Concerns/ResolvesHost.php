<?php

namespace App\Http\Requests\Concerns;

use App\Enums\JurisdictionLevel;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * For requests creating a record hosted by a club, district, or the region. Officers always host at their own level;
 * only admins choose, and only when creating.
 *
 * @mixin FormRequest
 */
trait ResolvesHost
{
    /**
     * Rules for the host fields: required for an admin creating a record, prohibited otherwise.
     *
     * @return array<string, array<mixed>>
     */
    protected function hostRules(bool $creating): array
    {
        $choosesHost = $creating && $this->user()?->isAdmin();

        return [
            'level' => $choosesHost ? ['required', Rule::enum(JurisdictionLevel::class)] : ['prohibited'],
            'chapter_id' => $choosesHost ? ['required_if:level,club', 'nullable', 'integer', Rule::exists('chapters', 'id')] : ['prohibited'],
            'district_id' => $choosesHost ? ['required_if:level,district', 'nullable', 'integer', Rule::exists('districts', 'id')] : ['prohibited'],
        ];
    }

    /**
     * Where a new record is hosted: chosen by an admin, otherwise the officer's own level.
     *
     * @return array{level: JurisdictionLevel|null, chapter_id: int|null, district_id: int|null}
     */
    public function host(): array
    {
        /** @var User $user */
        $user = $this->user();

        $level = $user->isAdmin() ? JurisdictionLevel::tryFrom((string) $this->input('level')) : $user->level;

        return match ($level) {
            JurisdictionLevel::Club => [
                'level' => $level,
                'chapter_id' => $user->isAdmin() ? ($this->integer('chapter_id') ?: null) : $user->chapter_id,
                'district_id' => null,
            ],
            JurisdictionLevel::District => [
                'level' => $level,
                'chapter_id' => null,
                'district_id' => $user->isAdmin() ? ($this->integer('district_id') ?: null) : $user->district_id,
            ],
            JurisdictionLevel::Region => ['level' => $level, 'chapter_id' => null, 'district_id' => null],
            null => ['level' => null, 'chapter_id' => null, 'district_id' => null],
        };
    }
}

<?php

namespace App\Http\Requests;

use App\Enums\JurisdictionLevel;
use App\Enums\MeetingType;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Meeting details. The host (club, district, or region) comes from the secretary's own jurisdiction; only admins
 * choose it, and only when creating.
 */
class MeetingRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $user */
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        /** @var Meeting|null $meeting */
        $meeting = $this->route('meeting');

        if ($meeting !== null) {
            return $user->can('manage', $meeting);
        }

        $host = $this->host();

        return $user->can('host', [Meeting::class, $host['level'], $host['chapter_id'], $host['district_id']]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $choosesHost = $this->route('meeting') === null && $this->user()?->isAdmin();

        return [
            'type' => ['required', Rule::enum(MeetingType::class)],
            'title' => ['required', 'string', 'max:150'],
            'held_on' => ['required', 'date'],
            'starts_at' => ['nullable', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'level' => $choosesHost ? ['required', Rule::enum(JurisdictionLevel::class)] : ['prohibited'],
            'chapter_id' => $choosesHost ? ['required_if:level,club', 'nullable', 'integer', Rule::exists('chapters', 'id')] : ['prohibited'],
            'district_id' => $choosesHost ? ['required_if:level,district', 'nullable', 'integer', Rule::exists('districts', 'id')] : ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'held_on' => 'date',
            'starts_at' => 'start time',
            'chapter_id' => 'club',
            'district_id' => 'district',
        ];
    }

    /**
     * Where a new meeting is hosted: chosen by an admin, otherwise the secretary's own level.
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

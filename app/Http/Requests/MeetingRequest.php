<?php

namespace App\Http\Requests;

use App\Enums\MeetingType;
use App\Http\Requests\Concerns\ResolvesHost;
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
    use ResolvesHost;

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
        return [
            'type' => ['required', Rule::enum(MeetingType::class)],
            'title' => ['required', 'string', 'max:150'],
            'held_on' => ['required', 'date'],
            'starts_at' => ['nullable', 'date_format:H:i'],
            'location' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:5000'],
            ...$this->hostRules($this->route('meeting') === null),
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
}

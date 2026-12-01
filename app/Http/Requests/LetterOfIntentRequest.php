<?php

namespace App\Http\Requests;

use App\Enums\JurisdictionLevel;
use App\Enums\LetterOfIntentType;
use App\Models\LetterOfIntent;
use App\Models\User;
use App\Services\Applicants\ApplicantProgress;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A letter of intent. Club and district secretaries prepare letters for their own club or district; regional
 * secretaries and admins choose the club or district when creating.
 */
class LetterOfIntentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var User|null $user */
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        $letter = $this->letter();

        if ($letter !== null) {
            return $user->can('manage', $letter);
        }

        $host = $this->host();

        return $user->can('prepare', [LetterOfIntent::class, $host['level'], $host['chapter_id'], $host['district_id']]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $choosesHost = $this->letter() === null && $this->choosesHost();

        return [
            'type' => ['required', Rule::enum(LetterOfIntentType::class)],
            'letter_date' => ['required', 'date'],
            'event_date' => ['nullable', 'date'],
            'event_time' => ['nullable', 'date_format:H:i'],
            'venue' => ['nullable', 'string', 'max:255'],
            'salutation' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:10000'],
            'applicant_ids' => ['array'],
            'applicant_ids.*' => ['integer', 'distinct'],
            'level' => $choosesHost ? ['required', Rule::in([JurisdictionLevel::Club->value, JurisdictionLevel::District->value])] : ['prohibited'],
            'chapter_id' => $choosesHost ? ['required_if:level,club', 'nullable', 'integer', Rule::exists('chapters', 'id')] : ['prohibited'],
            'district_id' => $choosesHost ? ['required_if:level,district', 'nullable', 'integer', Rule::exists('districts', 'id')] : ['prohibited'],
        ];
    }

    /**
     * Applicants must be applicants of the letter's club or district.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $host = $this->host();

            if ($host['level'] === null) {
                return;
            }

            $allowed = app(ApplicantProgress::class)
                ->applicants($host['level'], $host['chapter_id'], $host['district_id'])
                ->modelKeys();
            $kept = $this->letter()?->applicants()->pluck('members.id')->all() ?? [];

            if (array_diff($this->applicantIds(), [...$allowed, ...$kept]) !== []) {
                $validator->errors()->add('applicant_ids', 'Pick applicants of this club or district only.');
            }
        }];
    }

    /**
     * @return list<int>
     */
    public function applicantIds(): array
    {
        return array_values(array_map('intval', (array) $this->input('applicant_ids', [])));
    }

    /**
     * The club or district the letter is for: the letter's own when editing, otherwise the officer's, or the one an
     * admin or regional officer chose.
     *
     * @return array{level: JurisdictionLevel|null, chapter_id: int|null, district_id: int|null}
     */
    public function host(): array
    {
        $letter = $this->letter();

        if ($letter !== null) {
            return ['level' => $letter->level, 'chapter_id' => $letter->chapter_id, 'district_id' => $letter->district_id];
        }

        /** @var User $user */
        $user = $this->user();
        $level = $this->choosesHost() ? JurisdictionLevel::tryFrom((string) $this->input('level')) : $user->level;

        return match ($level) {
            JurisdictionLevel::Club => ['level' => $level, 'chapter_id' => $this->choosesHost() ? ($this->integer('chapter_id') ?: null) : $user->chapter_id, 'district_id' => null],
            JurisdictionLevel::District => ['level' => $level, 'chapter_id' => null, 'district_id' => $this->choosesHost() ? ($this->integer('district_id') ?: null) : $user->district_id],
            default => ['level' => null, 'chapter_id' => null, 'district_id' => null],
        };
    }

    private function choosesHost(): bool
    {
        /** @var User $user */
        $user = $this->user();

        return $user->isAdmin() || $user->level === JurisdictionLevel::Region;
    }

    private function letter(): ?LetterOfIntent
    {
        $letter = $this->route('letter');

        return $letter instanceof LetterOfIntent ? $letter : null;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'letter_date' => 'letter date',
            'event_date' => 'activity date',
            'event_time' => 'activity time',
            'applicant_ids' => 'applicants',
            'chapter_id' => 'club',
            'district_id' => 'district',
        ];
    }
}

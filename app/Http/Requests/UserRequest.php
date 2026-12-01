<?php

namespace App\Http\Requests;

use App\Enums\JurisdictionLevel;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    /**
     * Roles that are assigned to a region, district, or club.
     *
     * @var list<string>
     */
    private const array OFFICER_ROLES = [User::ROLE_PRESIDENT, User::ROLE_SECRETARY, User::ROLE_TREASURER];

    public function authorize(): bool
    {
        return $this->user()?->can('users.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User|null $user */
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                Rule::requiredIf(blank($user?->username)),
                'nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user),
            ],
            'role' => ['required', Rule::in([...User::STAFF_ROLES, User::ROLE_MEMBER])],
            'is_active' => ['boolean'],
            'level' => [Rule::requiredIf($this->isOfficerRole()), 'nullable', Rule::enum(JurisdictionLevel::class)],
            'district_id' => [
                Rule::requiredIf($this->isOfficerRole() && $this->input('level') === JurisdictionLevel::District->value),
                'nullable', 'integer', Rule::exists('districts', 'id'),
            ],
            'chapter_id' => [
                Rule::requiredIf($this->isOfficerRole() && $this->input('level') === JurisdictionLevel::Club->value),
                'nullable', 'integer', Rule::exists('chapters', 'id'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'level.required' => 'Choose whether this officer serves at the regional, district, or club level.',
            'district_id.required' => 'Choose the district this officer serves.',
            'chapter_id.required' => 'Choose the club this officer serves.',
        ];
    }

    /**
     * The jurisdiction columns to store. Admins and portal members are not tied to a jurisdiction.
     *
     * @return array{level: JurisdictionLevel|null, district_id: int|null, chapter_id: int|null}
     */
    public function jurisdiction(): array
    {
        $level = $this->isOfficerRole() ? JurisdictionLevel::from($this->string('level')->toString()) : null;

        return [
            'level' => $level,
            'district_id' => $level === JurisdictionLevel::District ? $this->integer('district_id') : null,
            'chapter_id' => $level === JurisdictionLevel::Club ? $this->integer('chapter_id') : null,
        ];
    }

    private function isOfficerRole(): bool
    {
        return in_array($this->input('role'), self::OFFICER_ROLES, true);
    }
}

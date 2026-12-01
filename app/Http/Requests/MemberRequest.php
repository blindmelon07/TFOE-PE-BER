<?php

namespace App\Http\Requests;

use App\Enums\CivilStatus;
use App\Enums\Gender;
use App\Enums\MemberStatus;
use App\Http\Requests\Concerns\ChecksJurisdiction;
use App\Models\Member;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MemberRequest extends FormRequest
{
    use ChecksJurisdiction;

    public function authorize(): bool
    {
        return $this->user()?->can('members.manage') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Member|null $member */
        $member = $this->route('member');

        return [
            'member_no' => ['nullable', 'string', 'max:30', Rule::unique('members', 'member_no')->ignore($member)],
            'national_id_no' => ['nullable', 'string', 'max:30'],
            // Moving an existing member to another club goes through a transfer, so the club is fixed on edit.
            'chapter_id' => $member
                ? ['sometimes', 'integer', Rule::in([$member->chapter_id])]
                : ['required', 'integer', $this->manageableChapterRule()],
            'sponsor_id' => ['nullable', 'integer', Rule::exists('members', 'id'), Rule::notIn(array_filter([$member?->id]))],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'suffix' => ['nullable', 'string', 'max:20'],
            'alias' => ['nullable', 'string', 'max:100'],
            'batch_name' => ['nullable', 'string', 'max:100'],
            'other_positions' => ['nullable', 'string', 'max:255'],
            'birthdate' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'civil_status' => ['nullable', Rule::enum(CivilStatus::class)],
            'address' => ['nullable', 'string', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'initiated_at' => ['nullable', 'date'],
            'status' => ['required', Rule::enum(MemberStatus::class)],
            'status_effective_on' => ['nullable', 'date', 'before_or_equal:today'],
            'status_reason' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'signature' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:1024'],
            'confirmed_not_duplicate' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'initiated_at' => 'date inducted',
            'national_id_no' => 'national I.D. No.',
            'status_effective_on' => 'effective date',
            'status_reason' => 'reason',
        ];
    }
}

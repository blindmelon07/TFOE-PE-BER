<?php

namespace App\Http\Requests;

use App\Models\Member;
use App\Models\MemberTransfer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMemberTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Member $member */
        $member = $this->route('member');

        return $this->user()?->can('request', [MemberTransfer::class, $member]) ?? false;
    }

    /**
     * Any club in the region can receive a member, so the destination is not limited to the sender's jurisdiction.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'to_chapter_id' => ['required', 'integer', Rule::exists('chapters', 'id')],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'to_chapter_id' => 'receiving club',
        ];
    }
}

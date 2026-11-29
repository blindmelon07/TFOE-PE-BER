<?php

namespace App\Http\Requests;

use App\Enums\DocumentType;
use App\Http\Requests\Concerns\ChecksJurisdiction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IssueDocumentRequest extends FormRequest
{
    use ChecksJurisdiction;

    public function authorize(): bool
    {
        return $this->user()?->can('documents.issue') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', $this->manageableMemberRule()],
            'type' => ['required', Rule::enum(DocumentType::class)],
            'payment_id' => [
                Rule::requiredIf($this->input('type') === DocumentType::OfficialReceipt->value),
                'nullable', 'integer',
                Rule::exists('payments', 'id')->where('member_id', $this->integer('member_id')),
            ],
        ];
    }
}

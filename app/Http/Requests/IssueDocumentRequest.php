<?php

namespace App\Http\Requests;

use App\Enums\DocumentType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IssueDocumentRequest extends FormRequest
{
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
            'member_id' => ['required', 'integer', Rule::exists('members', 'id')->whereNull('deleted_at')],
            'type' => ['required', Rule::enum(DocumentType::class)],
            'payment_id' => [
                Rule::requiredIf($this->input('type') === DocumentType::OfficialReceipt->value),
                'nullable', 'integer',
                Rule::exists('payments', 'id')->where('member_id', $this->integer('member_id')),
            ],
        ];
    }
}

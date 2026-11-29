<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ChecksJurisdiction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBillingRequest extends FormRequest
{
    use ChecksJurisdiction;

    public function authorize(): bool
    {
        return $this->user()?->can('billings.manage') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', $this->manageableMemberRule()],
            'fee_type_id' => ['nullable', 'integer', Rule::exists('fee_types', 'id')],
            'description' => ['required', 'string', 'max:255'],
            'period_label' => [
                'nullable', 'string', 'max:30',
                Rule::unique('billings')->where(fn ($query) => $query
                    ->where('member_id', $this->integer('member_id'))
                    ->where('fee_type_id', $this->input('fee_type_id'))),
            ],
            'amount' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'due_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'period_label.unique' => 'This member already has a billing for this fee and period.',
        ];
    }
}

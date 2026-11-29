<?php

namespace App\Http\Requests;

use App\Enums\RemittanceType;
use App\Models\Remittance;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRemittanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $type = RemittanceType::tryFrom((string) $this->input('type'));

        return $type !== null && ($this->user()?->can('create', [Remittance::class, $type]) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(RemittanceType::class)],
            'counterparty_id' => ['nullable', 'integer'],
            'period_from' => ['nullable', 'date', 'before_or_equal:period_to'],
            'period_to' => ['required', 'date', 'before_or_equal:today'],
            'payment_ids' => ['required', 'array', 'min:1'],
            'payment_ids.*' => ['integer', 'distinct'],
            'remitted_on' => ['required', 'date', 'before_or_equal:today'],
            'transfer_reference' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:255'],
            'proof' => [
                Rule::requiredIf(fn (): bool => RemittanceType::tryFrom((string) $this->input('type'))?->receiverIsExternal() ?? false),
                'nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payment_ids.required' => 'There are no payments to remit for this period.',
            'remitted_on.required' => 'Enter the date the money was handed over or transferred.',
            'proof.required' => 'Attach the deposit slip or transfer receipt for the remittance to National.',
        ];
    }

    public function remittanceType(): RemittanceType
    {
        return RemittanceType::from($this->string('type')->toString());
    }

    /**
     * @return list<int>
     */
    public function paymentIds(): array
    {
        return array_values(array_map('intval', (array) $this->validated('payment_ids')));
    }
}

<?php

namespace App\Http\Requests;

use App\Enums\PaymentMethod;
use App\Http\Requests\Concerns\ChecksJurisdiction;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordPaymentRequest extends FormRequest
{
    use ChecksJurisdiction;

    public function authorize(): bool
    {
        return $this->user()?->can('payments.record') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'member_id' => ['required', 'integer', $this->manageableMemberRule()],
            'method' => ['required', Rule::enum(PaymentMethod::class)->only(PaymentMethod::manual())],
            'paid_at' => ['required', 'date', 'before_or_equal:now'],
            'remarks' => ['nullable', 'string', 'max:255'],
            'allocations' => ['required', 'array', 'min:1'],
            'allocations.*' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * Allocations as billing id => centavos.
     *
     * @return array<int, int>
     */
    public function allocationsInCentavos(): array
    {
        $allocations = [];

        foreach ((array) $this->validated('allocations') as $billingId => $amount) {
            $allocations[(int) $billingId] = Money::toCentavos($amount);
        }

        return $allocations;
    }
}

<?php

namespace App\Http\Requests;

use App\Enums\FeeFrequency;
use App\Models\FeeType;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeeTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('fee-types.manage') ?? false;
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
        /** @var FeeType|null $feeType */
        $feeType = $this->route('fee_type');

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('fee_types', 'code')->ignore($feeType)],
            'description' => ['nullable', 'string', 'max:1000'],
            'amount' => ['required', 'numeric', 'min:1', 'max:10000000'],
            'frequency' => ['required', Rule::enum(FeeFrequency::class)],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * Validated data with the amount converted to centavos.
     *
     * @return array<string, mixed>
     */
    public function feeTypeData(): array
    {
        return [...$this->validated(), 'amount' => Money::toCentavos($this->validated('amount'))];
    }
}

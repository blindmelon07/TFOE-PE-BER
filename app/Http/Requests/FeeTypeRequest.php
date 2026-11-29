<?php

namespace App\Http\Requests;

use App\Enums\FeeFrequency;
use App\Models\FeeType;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'district_share' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'region_share' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'frequency' => ['required', Rule::enum(FeeFrequency::class)],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $data = $this->feeTypeData();

                if ($data['amount'] < $data['district_share'] + $data['region_share']) {
                    $validator->errors()->add('district_share', 'The district and regional shares cannot be more than the fee amount.');
                }
            },
        ];
    }

    /**
     * Validated data with the amount converted to centavos.
     *
     * @return array<string, mixed>
     */
    public function feeTypeData(): array
    {
        return [
            ...$this->validated(),
            'amount' => Money::toCentavos($this->validated('amount')),
            'district_share' => Money::toCentavos($this->validated('district_share') ?? 0),
            'region_share' => Money::toCentavos($this->validated('region_share') ?? 0),
        ];
    }
}

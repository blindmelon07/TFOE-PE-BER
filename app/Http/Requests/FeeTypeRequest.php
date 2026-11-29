<?php

namespace App\Http\Requests;

use App\Enums\FeeFrequency;
use App\Enums\ShareAllocation;
use App\Models\FeeType;
use App\Support\Money;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class FeeTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('fee-types.manage') ?? false;
    }

    /**
     * Blank item rows are dropped. With items, the amount is their total.
     */
    protected function prepareForValidation(): void
    {
        $items = array_values(array_filter(
            (array) $this->input('items', []),
            fn (mixed $item): bool => is_array($item) && (filled($item['name'] ?? null) || filled($item['amount'] ?? null)),
        ));

        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'items' => $items,
            'amount' => $items === []
                ? $this->input('amount')
                : number_format(array_sum(array_map(fn (array $item): int => Money::toCentavos($item['amount'] ?? 0), $items)) / 100, 2, '.', ''),
        ]);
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
            'items' => ['array', 'max:50'],
            'items.*.name' => ['required', 'string', 'max:100'],
            'items.*.amount' => ['required', 'numeric', 'min:0.01', 'max:10000000'],
            'items.*.allocation' => ['required', Rule::enum(ShareAllocation::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.*.name.required' => 'Each line item needs a name.',
            'items.*.amount.required' => 'Each line item needs an amount.',
            'items.*.allocation.required' => 'Choose who each line item goes to.',
        ];
    }

    /**
     * Validated fee type columns with the amount converted to centavos.
     *
     * @return array<string, mixed>
     */
    public function feeTypeData(): array
    {
        return [
            ...Arr::except($this->validated(), ['items']),
            'amount' => Money::toCentavos($this->validated('amount')),
        ];
    }

    /**
     * Line items in centavos, in the order entered.
     *
     * @return list<array{name: string, amount: int, allocation: ShareAllocation}>
     */
    public function items(): array
    {
        return array_map(fn (array $item): array => [
            'name' => trim($item['name']),
            'amount' => Money::toCentavos($item['amount']),
            'allocation' => ShareAllocation::from($item['allocation']),
        ], array_values((array) $this->validated('items', [])));
    }
}

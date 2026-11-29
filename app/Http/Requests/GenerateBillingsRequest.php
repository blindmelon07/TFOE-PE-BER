<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateBillingsRequest extends FormRequest
{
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
            'fee_type_id' => ['required', 'integer', Rule::exists('fee_types', 'id')->where('is_active', true)],
            'period_label' => ['required', 'string', 'max:30'],
            'due_date' => ['nullable', 'date'],
            'chapter_id' => ['nullable', 'integer', Rule::exists('chapters', 'id')],
        ];
    }
}

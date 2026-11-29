<?php

namespace App\Http\Requests;

use App\Enums\OfficerPosition;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OfficerTermRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('officers.manage') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'chapter_id' => ['required', 'integer', Rule::exists('chapters', 'id')],
            'position' => ['required', Rule::enum(OfficerPosition::class)],
            'term_start' => ['required', 'date'],
            'term_end' => ['nullable', 'date', 'after_or_equal:term_start'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ChecksJurisdiction;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateBillingsRequest extends FormRequest
{
    use ChecksJurisdiction;

    public function authorize(): bool
    {
        return $this->user()?->can('billings.manage') ?? false;
    }

    /**
     * Club officers always generate billings for their own club only.
     */
    protected function prepareForValidation(): void
    {
        /** @var User|null $user */
        $user = $this->user();
        $chapterIds = $user?->manageableChapterIds();

        if ($chapterIds !== null && count($chapterIds) === 1 && blank($this->input('chapter_id'))) {
            $this->merge(['chapter_id' => $chapterIds[0]]);
        }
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
            'chapter_id' => [Rule::requiredIf(fn (): bool => ! ($this->user()?->isAdmin() ?? false)), 'nullable', 'integer', $this->manageableChapterRule()],
        ];
    }
}

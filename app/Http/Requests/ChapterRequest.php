<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\GeneratesCode;
use App\Models\Chapter;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChapterRequest extends FormRequest
{
    use GeneratesCode;

    public function authorize(): bool
    {
        return $this->user()?->can('chapters.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);

        /** @var Chapter|null $chapter */
        $chapter = $this->route('chapter');
        $this->mergeGeneratedCode(Chapter::class, $chapter);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Chapter|null $chapter */
        $chapter = $this->route('chapter');

        return [
            'district_id' => ['required', 'integer', Rule::exists('districts', 'id')],
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('chapters', 'code')->ignore($chapter)],
            'location' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }
}

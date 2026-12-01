<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\GeneratesCode;
use App\Models\District;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DistrictRequest extends FormRequest
{
    use GeneratesCode;

    public function authorize(): bool
    {
        return $this->user()?->can('chapters.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);

        /** @var District|null $district */
        $district = $this->route('district');
        $this->mergeGeneratedCode(District::class, $district);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var District|null $district */
        $district = $this->route('district');

        return [
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('districts', 'code')->ignore($district)],
            'governor_name' => ['nullable', 'string', 'max:150'],
            'is_active' => ['boolean'],
        ];
    }
}

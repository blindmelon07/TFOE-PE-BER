<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('settings.manage') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'org_name' => ['required', 'string', 'max:150'],
            'org_short_name' => ['required', 'string', 'max:20'],
            'org_address' => ['nullable', 'string', 'max:255'],
            'org_email' => ['nullable', 'email', 'max:255'],
            'org_phone' => ['nullable', 'string', 'max:50'],
            'member_no_prefix' => ['required', 'string', 'max:10', 'alpha_dash'],
            'or_prefix' => ['required', 'string', 'max:10'],
            'president_name' => ['nullable', 'string', 'max:150'],
            'secretary_name' => ['nullable', 'string', 'max:150'],
            'treasurer_name' => ['nullable', 'string', 'max:150'],
            'national_president_name' => ['nullable', 'string', 'max:150'],
            'secretary_general_name' => ['nullable', 'string', 'max:150'],
            'peil_director_name' => ['nullable', 'string', 'max:150'],
            'id_card_validity_years' => ['required', 'integer', 'min:1', 'max:10'],
            'good_standing_grace_days' => ['required', 'integer', 'min:0', 'max:365'],
            'reminder_days_before_due' => ['required', 'integer', 'min:0', 'max:60'],
            'reminder_overdue_interval_days' => ['required', 'integer', 'min:0', 'max:90'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg', 'max:1024'],
        ];
    }
}

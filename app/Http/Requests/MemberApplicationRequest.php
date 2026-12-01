<?php

namespace App\Http\Requests;

use App\Enums\ApplicationType;
use App\Enums\CompanyType;
use App\Enums\EmploymentStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MemberApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('members.manage') ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $text = fn (int $max = 255): array => ['nullable', 'string', "max:{$max}"];

        $rules = [
            'application_type' => ['nullable', Rule::enum(ApplicationType::class)],
            'place_of_birth' => $text(),
            'blood_type' => $text(5),
            'religion' => $text(100),
            'height' => $text(20),
            'weight' => $text(20),
            'nationality' => $text(50),
            'gsis_sss_no' => $text(30),
            'philhealth_no' => $text(30),
            'hdmf_no' => $text(30),
            'tin' => $text(30),
            'business_name' => $text(),
            'business_position' => $text(),
            'business_length' => $text(50),
            'spouse_name' => $text(),
            'emergency_contact_name' => $text(),
            'emergency_contact_number' => $text(30),
            'tertiary_school' => $text(),
            'tertiary_year' => $text(10),
            'tertiary_course' => $text(),
            'postgrad_school' => $text(),
            'postgrad_year' => $text(10),
            'postgrad_course' => $text(),
            'hobbies' => $text(),
            'facebook' => $text(),
            'employment_status' => ['nullable', Rule::enum(EmploymentStatus::class)],
            'company_type' => ['nullable', Rule::enum(CompanyType::class)],
            'work_email' => ['nullable', 'email', 'max:255'],
            'work_facebook' => $text(),
        ];

        foreach (['present', 'work'] as $prefix) {
            $rules["{$prefix}_unit"] = $text(50);
            $rules["{$prefix}_house"] = $text(50);
            $rules["{$prefix}_street"] = $text();
            $rules["{$prefix}_subdivision"] = $text();
            $rules["{$prefix}_barangay"] = $text();
            $rules["{$prefix}_city"] = $text();
            $rules["{$prefix}_postal_code"] = $text(10);
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'gsis_sss_no' => 'GSIS/SSS No.',
            'philhealth_no' => 'PhilHealth No.',
            'hdmf_no' => 'HDMF No.',
            'tin' => 'TIN',
            'work_email' => 'work email',
        ];
    }
}

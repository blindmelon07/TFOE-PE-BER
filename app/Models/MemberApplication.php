<?php

namespace App\Models;

use App\Concerns\Auditable;
use App\Enums\ApplicationType;
use App\Enums\CompanyType;
use App\Enums\EmploymentStatus;
use Database\Factories\MemberApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * The details a member gives on the Eagles Membership Application Form (TFOE(PE) Form No. 1).
 * Government ID numbers are encrypted, hidden from serialization, and masked in the audit trail.
 *
 * @property int $id
 * @property int $member_id
 * @property ApplicationType|null $application_type
 * @property string|null $place_of_birth
 * @property string|null $blood_type
 * @property string|null $religion
 * @property string|null $height
 * @property string|null $weight
 * @property string|null $nationality
 * @property string|null $gsis_sss_no
 * @property string|null $philhealth_no
 * @property string|null $hdmf_no
 * @property string|null $tin
 * @property string|null $business_name
 * @property string|null $business_position
 * @property string|null $business_length
 * @property string|null $spouse_name
 * @property string|null $emergency_contact_name
 * @property string|null $emergency_contact_number
 * @property string|null $tertiary_school
 * @property string|null $tertiary_year
 * @property string|null $tertiary_course
 * @property string|null $postgrad_school
 * @property string|null $postgrad_year
 * @property string|null $postgrad_course
 * @property string|null $hobbies
 * @property string|null $present_unit
 * @property string|null $present_house
 * @property string|null $present_street
 * @property string|null $present_subdivision
 * @property string|null $present_barangay
 * @property string|null $present_city
 * @property string|null $present_postal_code
 * @property string|null $facebook
 * @property EmploymentStatus|null $employment_status
 * @property CompanyType|null $company_type
 * @property string|null $work_unit
 * @property string|null $work_house
 * @property string|null $work_street
 * @property string|null $work_subdivision
 * @property string|null $work_barangay
 * @property string|null $work_city
 * @property string|null $work_postal_code
 * @property string|null $work_email
 * @property string|null $work_facebook
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Member $member
 */
#[Fillable([
    'application_type', 'place_of_birth', 'blood_type', 'religion', 'height', 'weight', 'nationality',
    'gsis_sss_no', 'philhealth_no', 'hdmf_no', 'tin',
    'business_name', 'business_position', 'business_length', 'spouse_name', 'emergency_contact_name', 'emergency_contact_number',
    'tertiary_school', 'tertiary_year', 'tertiary_course', 'postgrad_school', 'postgrad_year', 'postgrad_course', 'hobbies',
    'present_unit', 'present_house', 'present_street', 'present_subdivision', 'present_barangay', 'present_city', 'present_postal_code',
    'facebook', 'employment_status', 'company_type',
    'work_unit', 'work_house', 'work_street', 'work_subdivision', 'work_barangay', 'work_city', 'work_postal_code', 'work_email', 'work_facebook',
])]
class MemberApplication extends Model
{
    /** @use HasFactory<MemberApplicationFactory> */
    use Auditable, HasFactory;

    /**
     * Government ID numbers.
     *
     * @var list<string>
     */
    public const array GOVERNMENT_IDS = ['gsis_sss_no', 'philhealth_no', 'hdmf_no', 'tin'];

    /**
     * @var list<string>
     */
    protected $hidden = self::GOVERNMENT_IDS;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'application_type' => ApplicationType::class,
            'employment_status' => EmploymentStatus::class,
            'company_type' => CompanyType::class,
            'gsis_sss_no' => 'encrypted',
            'philhealth_no' => 'encrypted',
            'hdmf_no' => 'encrypted',
            'tin' => 'encrypted',
        ];
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}

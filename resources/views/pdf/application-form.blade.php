<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Eagles Membership Application Form</title>
    <style>
        @page { margin: 24px 30px 24px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 7.5px; color: #111; }
        .watermark { position: fixed; top: 300px; left: 110px; width: 330px; opacity: 0.07; }
        .masthead { width: 100%; border-collapse: collapse; }
        .masthead td { text-align: center; vertical-align: middle; }
        .masthead .side { width: 90px; }
        .masthead img { max-height: 58px; max-width: 80px; }
        .masthead .org { font-size: 11px; font-family: 'DejaVu Serif', serif; }
        .masthead .line { font-size: 8.5px; font-family: 'DejaVu Serif', serif; }
        .masthead .motto { font-size: 8.5px; color: #c00; font-style: italic; font-weight: bold; }
        .masthead .city { font-size: 8.5px; font-weight: bold; font-family: 'DejaVu Serif', serif; }
        .title { width: 100%; border-collapse: collapse; margin: 6px 0 2px; }
        .title .name { text-align: center; font-size: 13px; font-weight: bold; padding-left: 90px; }
        .title .form-no { width: 120px; border: 1px solid #111; text-align: center; font-weight: bold; font-size: 9px; padding: 4px; }
        .instruction { font-weight: bold; font-size: 7px; }
        .section { font-weight: bold; font-size: 8px; margin-top: 3px; }
        table.box { width: 100%; border-collapse: collapse; }
        table.box td { border: 1px solid #111; padding: 1px 3px; vertical-align: top; }
        .label { font-size: 6.5px; color: #222; }
        .value { font-size: 8px; font-weight: bold; text-transform: uppercase; text-align: center; min-height: 10px; }
        .value-left { font-size: 8px; font-weight: bold; text-transform: uppercase; }
        .check { display: inline-block; width: 13px; height: 11px; border: 1px solid #111; text-align: center; font-weight: bold; font-size: 9px; line-height: 11px; vertical-align: middle; margin: 0 3px 0 8px; }
        .options { padding: 3px 2px; font-size: 7.5px; }
        .photo { width: 112px; text-align: center; vertical-align: middle; border: 1px solid #111; }
        .photo img { width: 106px; height: 106px; }
        .photo .caption { font-weight: bold; font-size: 7px; text-transform: uppercase; }
        .declaration { font-size: 7.5px; text-align: justify; padding: 6px 10px; line-height: 1.35; }
        .signatories { width: 100%; border-collapse: collapse; border: 1px solid #111; }
        .signatories td { width: 50%; text-align: center; padding: 1px 6px; vertical-align: bottom; }
        .signatories .caption { text-align: left; font-weight: bold; padding-top: 6px; }
        .signatories .name { font-weight: bold; font-size: 8px; padding-top: 14px; text-transform: uppercase; }
        .signatories .role { font-size: 7.5px; }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
@if ($logo)<img class="watermark" src="{{ $logo }}" alt="">@endif
@php
    $box = fn (bool $checked): string => '<span class="check">'.($checked ? '/' : '&nbsp;').'</span>';
    $show = fn (?string $text): string => filled($text) ? e($text) : '&nbsp;';
    $eagle = fn (?string $name): string => filled($name) ? 'Eagle '.e($name) : '&nbsp;';
@endphp

@foreach ($forms as $index => $form)
    @php
        /** @var \App\Models\Member $member */
        $member = $form['member'];
        /** @var \App\Models\MemberApplication $application */
        $application = $form['application'];
        $ids = $form['governmentIds'];
        $signatories = $form['signatories'];
        $hasPresentAddress = collect(['present_unit', 'present_house', 'present_street', 'present_subdivision', 'present_barangay', 'present_city'])
            ->contains(fn (string $field): bool => filled($application->{$field}));
    @endphp

    <table class="masthead">
        <tr>
            <td class="side">@if ($flag)<img src="{{ $flag }}" alt="">@endif</td>
            <td>
                <div class="org">THE FRATERNAL ORDER OF EAGLES</div>
                <div class="line">(Philippine Eagles)</div>
                <div class="line">First Philippine-Born Fraternal Socio-Civic Organization</div>
                <div class="motto">Service Through Strong Brotherhood</div>
                <div class="city">Quezon City, Philippines</div>
            </td>
            <td class="side">@if ($logo)<img src="{{ $logo }}" alt="">@endif</td>
        </tr>
    </table>

    <table class="title">
        <tr>
            <td class="name">Eagles Membership Application Form</td>
            <td class="form-no">TFOE(PE) FORM NO. 1</td>
        </tr>
    </table>

    <div class="instruction">PLEASE WRITE LEGIBLY and DO NOT LEAVE ANYTHING BLANK</div>
    <div class="section">A. APPLICATION TYPE</div>
    <table class="box">
        <tr>
            <td class="options" style="border: none;">
                {!! $box($application->application_type === \App\Enums\ApplicationType::New) !!} New Member
                {!! $box($application->application_type === \App\Enums\ApplicationType::BalikAgila) !!} Balik Agila
                {!! $box($application->application_type === \App\Enums\ApplicationType::Old) !!} Old Member
                &nbsp;&nbsp;&nbsp; Permanent ID No.
            </td>
            <td style="width: 150px;"><div class="value">{!! $show($member->national_id_no) !!}</div></td>
        </tr>
    </table>

    <div class="section">B. PERSONAL INFORMATION</div>
    <table class="box">
        <tr>
            <td style="padding: 0; border: none;">
                <table class="box">
                    <tr>
                        <td style="width: 30%;"><div class="label">(Last Name)</div><div class="value">{!! $show($member->last_name) !!}</div></td>
                        <td style="width: 30%;"><div class="label">(First Name)</div><div class="value">{!! $show($member->first_name) !!}</div></td>
                        <td style="width: 28%;"><div class="label">(Middle Name)</div><div class="value">{!! $show($member->middle_name) !!}</div></td>
                        <td><div class="label">Suffix</div><div class="value">{!! $show($member->suffix) !!}</div></td>
                    </tr>
                </table>
                <table class="box">
                    <tr>
                        <td style="width: 35%;"><div class="label">DATE of BIRTH (mm/dd/yyyy)</div><div class="value">{!! $show($member->birthdate?->format('m/d/Y')) !!}</div></td>
                        <td><div class="label">Place of Birth (City/ Municipality/Province)</div><div class="value">{!! $show($application->place_of_birth) !!}</div></td>
                    </tr>
                </table>
                <table class="box">
                    <tr>
                        <td style="width: 15%;"><div class="label">Gender</div><div class="value">{!! $show($member->gender?->label()) !!}</div></td>
                        <td style="width: 13%;"><div class="label">Blood Type</div><div class="value">{!! $show($application->blood_type) !!}</div></td>
                        <td style="width: 22%;"><div class="label">Religion</div><div class="value">{!! $show($application->religion) !!}</div></td>
                        <td style="width: 12%;"><div class="label">Height</div><div class="value">{!! $show($application->height) !!}</div></td>
                        <td style="width: 12%;"><div class="label">Weight</div><div class="value">{!! $show($application->weight) !!}</div></td>
                        <td><div class="label">Nationality</div><div class="value">{!! $show($application->nationality) !!}</div></td>
                    </tr>
                </table>
                <table class="box">
                    <tr>
                        <td style="width: 25%;"><div class="label">GSIS/SSS No.</div><div class="value">{!! $show($ids['gsis_sss_no']) !!}</div></td>
                        <td style="width: 25%;"><div class="label">PHILHEALTH No.</div><div class="value">{!! $show($ids['philhealth_no']) !!}</div></td>
                        <td style="width: 25%;"><div class="label">HDMF No.</div><div class="value">{!! $show($ids['hdmf_no']) !!}</div></td>
                        <td><div class="label">TIN</div><div class="value">{!! $show($ids['tin']) !!}</div></td>
                    </tr>
                </table>
                <table class="box">
                    <tr><td><span class="label">CONTACT NUMBER(S): </span><span class="value-left">{!! $show($member->mobile) !!}</span></td></tr>
                    <tr>
                        <td class="options">
                            <div class="label">Civil Status</div>
                            {!! $box($member->civil_status?->value === 'single') !!} Single
                            {!! $box($member->civil_status?->value === 'married') !!} Married
                            {!! $box($member->civil_status?->value === 'separated') !!} Separated
                            {!! $box($member->civil_status?->value === 'widowed') !!} Widow
                        </td>
                    </tr>
                </table>
            </td>
            <td class="photo">
                @if ($form['photo'])<img src="{{ $form['photo'] }}" alt="">@else<br><br><br>2x2 photo<br><br><br>@endif
                <div class="caption">{{ $member->full_name }}</div>
            </td>
        </tr>
    </table>

    <table class="box" style="margin-top: 3px;">
        <tr><td colspan="3"><strong>BUSINESS/PROFESSION</strong></td></tr>
        <tr>
            <td style="width: 38%;"><div class="label">Name of Business/Company</div><div class="value-left">{!! $show($application->business_name) !!}</div></td>
            <td style="width: 30%;"><div class="label">Position/Rank</div><div class="value-left">{!! $show($application->business_position) !!}</div></td>
            <td><div class="label">Length in Operation/Service</div><div class="value-left">{!! $show($application->business_length) !!}</div></td>
        </tr>
        <tr><td colspan="3"><span class="label">Spouse Name: </span><span class="value-left">{!! $show($application->spouse_name) !!}</span></td></tr>
        <tr>
            <td colspan="2"><span class="label">In case of Emergency, pls contact: </span><span class="value-left">{!! $show($application->emergency_contact_name) !!}</span></td>
            <td><span class="label">Contact No.: </span><span class="value-left">{!! $show($application->emergency_contact_number) !!}</span></td>
        </tr>
        <tr><td colspan="3"><strong>EDUCATIONAL ATTAINMENT</strong></td></tr>
        <tr>
            <td colspan="2"><span class="label">TERTIARY </span><span class="value-left">{!! $show($application->tertiary_school) !!}</span></td>
            <td><span class="label">YEAR GRADUATED: </span><span class="value-left">{!! $show($application->tertiary_year) !!}</span></td>
        </tr>
        <tr><td colspan="3"><span class="label">Course: </span><span class="value-left">{!! $show($application->tertiary_course) !!}</span></td></tr>
        <tr>
            <td colspan="2"><span class="label">POST GRADUATE </span><span class="value-left">{!! $show($application->postgrad_school) !!}</span></td>
            <td><span class="label">YEAR GRADUATED: </span><span class="value-left">{!! $show($application->postgrad_year) !!}</span></td>
        </tr>
        <tr><td colspan="3"><span class="label">Course: </span><span class="value-left">{!! $show($application->postgrad_course) !!}</span></td></tr>
        <tr><td colspan="3"><span class="label">HOBBIES and SPECIAL SKILLS: </span><span class="value-left">{!! $show($application->hobbies) !!}</span></td></tr>
    </table>

    <div class="section">C. ADDRESS</div>
    @foreach (['present' => 'PRESENT ADDRESS', 'work' => 'WORK ADDRESS'] as $prefix => $heading)
        <table class="box">
            <tr><td colspan="5"><strong>{{ $heading }}</strong></td></tr>
            @if ($prefix === 'work')
                <tr>
                    <td colspan="5" class="options">
                        <span class="label">Employment Status:</span>
                        {!! $box($application->employment_status === \App\Enums\EmploymentStatus::RegularPermanent) !!} Regular Permanent
                        {!! $box($application->employment_status === \App\Enums\EmploymentStatus::Proprietor) !!} Proprietor
                        {!! $box($application->employment_status === \App\Enums\EmploymentStatus::Ofw) !!} OFW
                        &nbsp;&nbsp; <span class="label">Company Type:</span>
                        {!! $box($application->company_type === \App\Enums\CompanyType::Government) !!} Government
                        {!! $box($application->company_type === \App\Enums\CompanyType::Private) !!} Private
                        {!! $box($application->company_type === \App\Enums\CompanyType::Others) !!} Others
                    </td>
                </tr>
            @endif
            @if ($prefix === 'present' && ! $hasPresentAddress && filled($member->address))
                <tr><td colspan="5"><div class="label">Address</div><div class="value">{{ $member->address }}</div></td></tr>
            @else
                <tr>
                    <td style="width: 14%;"><div class="label">Rm/Flr/Unit No.</div><div class="value">{!! $show($application->{$prefix.'_unit'}) !!}</div></td>
                    <td style="width: 16%;"><div class="label">House/Lot &amp; Blk #</div><div class="value">{!! $show($application->{$prefix.'_house'}) !!}</div></td>
                    <td style="width: 26%;"><div class="label">Street Name</div><div class="value">{!! $show($application->{$prefix.'_street'}) !!}</div></td>
                    <td style="width: 22%;"><div class="label">Subdivision</div><div class="value">{!! $show($application->{$prefix.'_subdivision'}) !!}</div></td>
                    <td><div class="label">Barangay/District</div><div class="value">{!! $show($application->{$prefix.'_barangay'}) !!}</div></td>
                </tr>
            @endif
            <tr>
                <td colspan="2"><div class="label">City/Municipality/Province</div><div class="value">{!! $show($application->{$prefix.'_city'}) !!}</div></td>
                <td><div class="label">Postal Code</div><div class="value">{!! $show($application->{$prefix.'_postal_code'}) !!}</div></td>
                <td><div class="label">Email Address</div><div class="value" style="text-transform: none;">{!! $show($prefix === 'present' ? $member->email : $application->work_email) !!}</div></td>
                <td><div class="label">Facebook Account</div><div class="value">{!! $show($prefix === 'present' ? $application->facebook : $application->work_facebook) !!}</div></td>
            </tr>
        </table>
    @endforeach

    <div class="section">D. SPONSOR (for new members only)</div>
    <table class="box">
        <tr>
            <td style="width: 70%;"><div class="label">Name of Sponsor (for new member)</div><div class="value-left">{!! $member->sponsor ? $eagle($member->sponsor->full_name) : '&nbsp;' !!}</div></td>
            <td><div class="label">Signature</div><div class="value">&nbsp;</div></td>
        </tr>
    </table>

    <div class="section">E. MEMBER'S CLUB DETAILS</div>
    <table class="box">
        <tr>
            <td style="width: 40%;"><div class="label">Name of CLUB</div><div class="value">{!! $show($member->chapter->name) !!}</div></td>
            <td style="width: 30%;"><div class="label">Club Position</div><div class="value">{!! $show($form['clubPosition']) !!}</div></td>
            <td><div class="label">Region</div><div class="value">{!! $show($region) !!}</div></td>
        </tr>
    </table>

    <div class="section">F. DECLARATION</div>
    <table class="box">
        <tr>
            <td class="declaration">
                I certify that the above information are true and correct to the best of my knowledge. This is to certify further that I had not been charge nor convicted of any kind, in any court of law, which I shall declare in a separate sheet if any. Furthermore, any wrongful declaration in this application shall be a ground of my termination as member of my Club and that of the Fraternal Order of Eagles (Philippine Eagles) without question and reservation.
            </td>
            <td style="width: 150px; text-align: center; vertical-align: bottom;">
                @if ($form['signature'])<img src="{{ $form['signature'] }}" alt="" style="max-width: 130px; max-height: 40px;"><br>@else<br><br><br>@endif
                <strong style="text-transform: uppercase;">{{ $member->full_name }}</strong><br>
                <span class="label">Signature of Applicant</span>
            </td>
        </tr>
    </table>

    <div class="section">G. ENDORSEMENT/APPROVAL</div>
    <table class="signatories">
        <tr>
            <td><div class="name">{!! $eagle($signatories['membership_chairman']) !!}</div><div class="role">Chairman, Club Membership Committee</div></td>
            <td><div class="name">{!! $eagle($signatories['club_president']) !!}</div><div class="role">Club President, EY {{ $year }}</div></td>
        </tr>
        <tr><td class="caption">Reviewed by:</td><td class="caption">Noted by:</td></tr>
        <tr>
            <td><div class="name">{!! $eagle($signatories['district_governor']) !!}</div><div class="role">District Governor, EY {{ $year }}</div></td>
            <td><div class="name">{!! $eagle($signatories['regional_governor']) !!}</div><div class="role">Regional Governor, EY {{ $year }}</div></td>
        </tr>
        <tr><td class="caption">Endorsed by:</td><td class="caption">Approved by:</td></tr>
        <tr>
            <td style="padding-bottom: 4px;"><div class="name">{!! $eagle($signatories['peil_director']) !!}</div><div class="role">PEIL Executive Director, EY {{ $year }}, TFOE(PE)</div></td>
            <td style="padding-bottom: 4px;"><div class="name">{!! $eagle($signatories['national_president']) !!}</div><div class="role">National President, EY {{ $year }}, TFOE(PE)</div></td>
        </tr>
    </table>

    @if (! $loop->last)
        <div class="page-break"></div>
    @endif
@endforeach
</body>
</html>

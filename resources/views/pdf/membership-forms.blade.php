<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Membership Forms – {{ $header['club'] }} {{ $header['year'] }}</title>
    <style>
        @page { margin: 30px 34px 36px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #111; }
        .masthead { width: 100%; border-collapse: collapse; }
        .masthead td { vertical-align: middle; text-align: center; }
        .masthead .side { width: 90px; }
        .masthead img { max-height: 62px; max-width: 86px; }
        .masthead .org { font-size: 14px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
        .masthead .line { font-size: 9.5px; }
        .masthead .motto { font-size: 9.5px; font-style: italic; }
        .form-title { text-align: center; font-size: 14px; font-weight: bold; margin: 10px 0 8px; text-transform: uppercase; }
        .scope { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 9.5px; }
        .scope td { padding: 2px 4px 2px 0; }
        .scope .label { font-weight: bold; white-space: nowrap; width: 1%; }
        .scope .value { border-bottom: 1px solid #111; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid th, table.grid td { border: 1px solid #111; padding: 3px 4px; }
        table.grid th { font-size: 8.5px; text-transform: uppercase; background: #e5e7eb; }
        table.grid td { height: 14px; }
        .center { text-align: center; }
        .small { font-size: 7.5px; font-weight: normal; text-transform: none; }
        .signatures { width: 100%; border-collapse: collapse; margin-top: 18px; }
        .signatures td { width: 33.33%; vertical-align: top; padding: 0 10px; font-size: 9px; }
        .signatures .caption { font-weight: bold; margin-bottom: 24px; }
        .signatures .name { border-top: 1px solid #111; padding-top: 2px; font-weight: bold; text-align: center; text-transform: uppercase; }
        .signatures .role { text-align: center; }
        .note { margin-top: 14px; font-style: italic; }
        .page-break { page-break-after: always; }
        .card { width: 100%; border-collapse: collapse; margin-bottom: 8px; page-break-inside: avoid; }
        .card td { border: 1px solid #111; padding: 3px 5px; vertical-align: top; }
        .card .no { width: 22px; text-align: center; font-weight: bold; vertical-align: middle; }
        .card .photo { width: 96px; height: 96px; text-align: center; vertical-align: middle; padding: 2px; color: #6b7280; font-size: 7.5px; }
        .card .photo img { width: 92px; height: 92px; }
        .card .sign { width: 120px; text-align: center; vertical-align: bottom; color: #6b7280; font-size: 7.5px; }
        .card .sign img { max-width: 112px; max-height: 60px; }
        .card .label { font-size: 7px; text-transform: uppercase; color: #4b5563; }
        .card .value { font-size: 9px; min-height: 11px; }
        .card .fields { padding: 0; }
        .fields-table { width: 100%; border-collapse: collapse; }
        .fields-table td { border: none; border-bottom: 1px solid #d1d5db; padding: 2px 5px; }
        .fields-table tr:last-child td { border-bottom: none; }
    </style>
</head>
<body>
@php
    $image = function (?string $path): ?string {
        if (blank($path) || ! is_file($path)) {
            return null;
        }

        return 'data:'.(mime_content_type($path) ?: 'image/png').';base64,'.base64_encode((string) file_get_contents($path));
    };
    $flag = $image($flagPath);
    $logo = $image($logoPath);
    $blankRows = max(0, 30 - $rows->count());
    $value = fn (?string $text): string => filled($text) ? e($text) : '&nbsp;';
@endphp

@foreach (['MEMBERS LIST as of '.$header['year'], 'I.D. FORMS'] as $formIndex => $formTitle)
    <table class="masthead">
        <tr>
            <td class="side">@if ($flag)<img src="{{ $flag }}" alt="">@endif</td>
            <td>
                <div class="org">The Fraternal Order of Eagles</div>
                <div class="line">(Philippine Eagles)</div>
                <div class="line">First Philippine-born Fraternal Socio-civic Organization</div>
                <div class="motto">"Service Through Strong Brotherhood"</div>
                <div class="line">Quezon City, Philippines</div>
            </td>
            <td class="side">@if ($logo)<img src="{{ $logo }}" alt="">@endif</td>
        </tr>
    </table>

    <div class="form-title">{{ $formTitle }}</div>

    <table class="scope">
        <tr>
            <td class="label">CLUB:</td>
            <td class="value">{{ $header['club'] }}</td>
            <td class="label">&nbsp;&nbsp;DISTRICT:</td>
            <td class="value">{{ $header['district'] }}</td>
            <td class="label">&nbsp;&nbsp;REGION:</td>
            <td class="value">{{ $header['region'] }}</td>
        </tr>
    </table>

    @if ($formIndex === 0)
        <table class="grid">
            <thead>
                <tr>
                    <th style="width: 22px;">L/I</th>
                    <th style="width: 44px;">Status<br><span class="small">Old/New</span></th>
                    <th style="width: 54px;">I.D. No.</th>
                    <th>Full Name</th>
                    <th>Position</th>
                    <th style="width: 50px;">Status</th>
                    <th style="width: 50px;">Remarks</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td class="center">{{ $row['no'] }}</td>
                        <td class="center">{{ $row['old_new'] }}</td>
                        <td class="center">{{ $row['national_id_no'] }}</td>
                        <td>{{ $row['name'] }}</td>
                        <td>{{ $row['position'] }}</td>
                        <td class="center">{{ $row['status'] }}</td>
                        <td class="center">{{ $row['remarks'] }}</td>
                    </tr>
                @endforeach
                @for ($i = 1; $i <= $blankRows; $i++)
                    <tr>
                        <td class="center">{{ $rows->count() + $i }}</td>
                        <td></td><td></td><td></td><td></td><td></td><td></td>
                    </tr>
                @endfor
            </tbody>
        </table>

        <table class="signatures">
            <tr>
                <td>
                    <div class="caption">Prepared By:</div>
                    <div class="name">{!! $value($header['secretary']) !!}</div>
                    <div class="role">Club Secretary E.Y. {{ $header['year'] }}</div>
                    <div style="margin-top: 8px;">Contact No.: ______________________</div>
                </td>
                <td>
                    <div class="caption">Checked By:</div>
                    <div class="name">{!! $value($header['treasurer']) !!}</div>
                    <div class="role">Club Treasurer E.Y. {{ $header['year'] }}</div>
                </td>
                <td>
                    <div class="caption">Confirmed By:</div>
                    <div class="name">{!! $value($header['president']) !!}</div>
                    <div class="role">Club President E.Y. {{ $header['year'] }}</div>
                </td>
            </tr>
        </table>
        <table class="signatures">
            <tr>
                <td></td>
                <td>
                    <div class="caption">Confirmed By:</div>
                    <div class="name">{!! $value($header['district_governor']) !!}</div>
                    <div class="role">District Governor</div>
                </td>
                <td>
                    <div class="caption">Approved By:</div>
                    <div class="name">{!! $value(filled($settings['president_name'] ?? null) ? 'Eagle '.$settings['president_name'] : null) !!}</div>
                    <div class="role">Regional Governor</div>
                </td>
            </tr>
        </table>

        <div class="note">Note: Kindly attach proof of payment for National Dues.</div>
        <div class="page-break"></div>
    @else
        @forelse ($rows as $row)
            @php $photo = $image($row['photo']); $signature = $image($row['signature']); @endphp
            <table class="card">
                <tr>
                    <td class="no">{{ $row['no'] }}</td>
                    <td class="photo">
                        @if ($photo)<img src="{{ $photo }}" alt="">@else Member's photo<br>(must be in Barong) @endif
                    </td>
                    <td class="fields">
                        <table class="fields-table">
                            <tr>
                                <td style="width: 50%;"><div class="label">Full name</div><div class="value"><strong>{{ $row['name'] }}</strong></div></td>
                                <td style="width: 25%;"><div class="label">I.D. No.</div><div class="value">{!! $value($row['national_id_no']) !!}</div></td>
                                <td style="width: 25%;"><div class="label">Old/New</div><div class="value">{{ $row['old_new'] }}</div></td>
                            </tr>
                            <tr>
                                <td><div class="label">Club position</div><div class="value">{{ $row['position'] }}</div></td>
                                <td colspan="2"><div class="label">Other positions (Dist., Rgn., Nat'l)</div><div class="value">{!! $value($row['other_positions']) !!}</div></td>
                            </tr>
                            <tr>
                                <td colspan="3"><div class="label">Complete address</div><div class="value">{!! $value($row['address']) !!}</div></td>
                            </tr>
                            <tr>
                                <td><div class="label">Contact number</div><div class="value">{!! $value($row['mobile']) !!}</div></td>
                                <td colspan="2"><div class="label">Date of birth</div><div class="value">{!! $value($row['birthdate']) !!}</div></td>
                            </tr>
                            <tr>
                                <td colspan="3"><div class="label">Contact in case of emergency (name, relationship, number)</div><div class="value">{!! $value($row['emergency_contact']) !!}</div></td>
                            </tr>
                        </table>
                    </td>
                    <td class="sign">
                        @if ($signature)<img src="{{ $signature }}" alt=""><br>@else<br><br><br><br>@endif
                        <div style="border-top: 1px solid #111; padding-top: 2px; color: #111;">Member's signature</div>
                    </td>
                </tr>
            </table>
        @empty
            <p class="center">No members on record for this club.</p>
        @endforelse
    @endif
@endforeach
</body>
</html>

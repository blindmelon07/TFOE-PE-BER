<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>I.D. Forms – {{ $header['club'] }} {{ $header['year'] }}</title>
    <style>
        @page { margin: 26px 30px 30px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 8px; color: #111; }
        .masthead { width: 100%; border-collapse: collapse; }
        .masthead td { vertical-align: middle; text-align: center; }
        .masthead .side { width: 110px; }
        .masthead img { max-height: 58px; max-width: 84px; }
        .masthead .org { font-size: 13px; font-weight: bold; text-transform: uppercase; }
        .masthead .line { font-size: 9px; }
        .masthead .motto { font-size: 9px; font-style: italic; }
        .form-title { text-align: center; font-size: 13px; font-weight: bold; margin: 6px 0; }
        .scope { width: 100%; border-collapse: collapse; margin-bottom: 6px; font-size: 9px; }
        .scope td { padding: 2px 4px 2px 0; }
        .scope .label { font-weight: bold; white-space: nowrap; width: 1%; }
        .scope .value { border-bottom: 1px solid #111; }
        table.grid { width: 100%; border-collapse: collapse; }
        table.grid th, table.grid td { border: 1px solid #111; padding: 2px 3px; vertical-align: middle; }
        table.grid th { font-size: 7.5px; background: #e5e7eb; text-align: center; }
        table.grid tr { page-break-inside: avoid; }
        table.grid td { height: 68px; }
        .center { text-align: center; }
        .small { font-size: 6.5px; font-weight: normal; }
        .photo { width: 74px; text-align: center; color: #6b7280; font-size: 6.5px; }
        .photo img { width: 66px; height: 66px; }
        table.grid th.photo { color: #111; font-size: 7.5px; }
        .sign { width: 96px; text-align: center; }
        .sign img { max-width: 90px; max-height: 60px; }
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
@endphp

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

<div class="form-title">I.D. FORMS</div>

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

<table class="grid">
    <thead>
        <tr>
            <th style="width: 20px;">L/I</th>
            <th style="width: 34px;">Status<br><span class="small">Old/New</span></th>
            <th style="width: 44px;">I.D. No.</th>
            <th style="width: 120px;">FULL NAME<br><span class="small">Eagle First, M.I. Surname</span></th>
            <th style="width: 80px;">Club Position</th>
            <th style="width: 70px;">Other Positions<br><span class="small">(Dist. Rgn, Nat'l)</span></th>
            <th>Complete Address</th>
            <th style="width: 62px;">Contact Number</th>
            <th style="width: 48px;">Date of Birth</th>
            <th style="width: 100px;">Contact In Case of Emergency</th>
            <th class="photo">Member's Photos<br><span class="small">(Must be in Barong)</span></th>
            <th class="sign">Member's Signature</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($rows as $row)
            @php $photo = $image($row['photo']); $signature = $image($row['signature']); @endphp
            <tr>
                <td class="center">{{ $row['no'] }}</td>
                <td class="center">{{ $row['old_new'] }}</td>
                <td class="center">{{ $row['national_id_no'] }}</td>
                <td>{{ $row['name'] }}</td>
                <td>{{ $row['position'] }}</td>
                <td>{{ $row['other_positions'] }}</td>
                <td>{{ $row['address'] }}</td>
                <td class="center">{{ $row['mobile'] }}</td>
                <td class="center">{{ $row['birthdate'] }}</td>
                <td>{{ $row['emergency_contact'] }}</td>
                <td class="photo">@if ($photo)<img src="{{ $photo }}" alt="">@endif</td>
                <td class="sign">@if ($signature)<img src="{{ $signature }}" alt="">@endif</td>
            </tr>
        @empty
            <tr><td colspan="12" class="center" style="height: 30px;">No members with a paid renewal for {{ $header['year'] }}.</td></tr>
        @endforelse
    </tbody>
</table>
</body>
</html>

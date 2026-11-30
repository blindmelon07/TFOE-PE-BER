<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Certificate of Good Standing {{ $documentNo }}</title>
    <style>
        @page { margin: 56px 64px; }
        body { font-family: 'DejaVu Serif', serif; font-size: 13px; color: #111827; line-height: 1.7; }
        .head { text-align: center; border-bottom: 2px solid #213053; padding-bottom: 12px; }
        .logo { height: 70px; }
        .org { font-size: 20px; font-weight: bold; text-transform: uppercase; color: #213053; letter-spacing: 1px; }
        .muted { color: #6b7280; font-size: 11px; }
        .title { text-align: center; font-size: 22px; letter-spacing: 2px; margin: 34px 0 24px; font-weight: bold; }
        .meta { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; margin-bottom: 18px; }
        p { text-align: justify; text-indent: 40px; margin: 0 0 14px; }
        .sign { margin-top: 60px; width: 100%; }
        .sign td { width: 50%; }
        .line { border-top: 1px solid #111827; width: 220px; padding-top: 4px; font-weight: bold; text-align: center; }
        .role { width: 220px; text-align: center; }
        .qr { position: fixed; right: 0; bottom: 22px; width: 84px; text-align: center; font-family: 'DejaVu Sans', sans-serif; font-size: 8px; color: #6b7280; }
        .qr img { width: 84px; height: 84px; display: block; }
        .foot { position: fixed; bottom: -20px; left: 0; right: 0; text-align: center; font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #6b7280; }
    </style>
</head>
<body>
<div class="head">
    @if ($logo)<img src="{{ $logo }}" class="logo" alt=""><br>@endif
    <div class="org">{{ $settings['org_name'] }}</div>
    <div class="muted">{{ $settings['org_address'] }}</div>
</div>

<div class="title">CERTIFICATE OF GOOD STANDING</div>

<div class="meta">
    Document No.: <strong>{{ $documentNo }}</strong><br>
    Date issued: {{ $issuedAt->format('F d, Y') }}<br>
    Valid until: {{ $validUntil?->format('F d, Y') }}
</div>

<p>TO WHOM IT MAY CONCERN:</p>

<p>
    This is to certify that <strong>{{ $member->full_name }}</strong>, Member No. <strong>{{ $member->member_no }}</strong>,
    of {{ $member->chapter->name }}, is a bona fide <strong>active member in good standing</strong> of {{ $settings['org_name'] }}.
</p>

<p>
    As of the date of this certificate, the above-named member has no outstanding dues, fees, or financial obligations
    with the organization, and has no pending disciplinary sanction on record.
</p>

<p>
    This certification is issued upon the request of the member for whatever legal purpose it may serve.
</p>

<table class="sign">
    <tr>
        <td>
            <div class="line">{{ $settings['treasurer_name'] }}&nbsp;</div>
            <div class="role">Treasurer</div>
        </td>
        <td>
            <div class="line">{{ $settings['president_name'] }}&nbsp;</div>
            <div class="role">President</div>
        </td>
    </tr>
</table>

<div class="qr"><img src="{{ $qrCode }}" alt="">Scan to verify</div>
<div class="foot">Verify the authenticity of this document at {{ $verificationUrl }} (code {{ $verificationCode }})</div>
</body>
</html>

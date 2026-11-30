<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Certificate of Membership {{ $documentNo }}</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: 'DejaVu Serif', serif; color: #1f2937; }
        .frame { position: absolute; top: 24px; left: 24px; right: 24px; bottom: 24px; border: 6px double #213053; }
        .inner { position: absolute; top: 40px; left: 40px; right: 40px; bottom: 40px; border: 1px solid #9a7425; text-align: center; padding: 30px 60px; }
        .logo { height: 80px; margin-bottom: 6px; }
        .org { font-size: 26px; letter-spacing: 2px; text-transform: uppercase; color: #213053; font-weight: bold; }
        .org-sub { font-size: 12px; color: #6b7280; margin-top: 2px; }
        .title { font-size: 40px; margin: 26px 0 6px; color: #111827; letter-spacing: 3px; }
        .lead { font-size: 14px; color: #4b5563; font-style: italic; }
        .name { font-size: 34px; font-weight: bold; margin: 16px auto 4px; border-bottom: 1px solid #9ca3af; display: inline-block; padding: 0 30px 4px; }
        .body { font-size: 14px; line-height: 1.7; margin: 14px 70px 0; }
        .sign { width: 100%; margin-top: 46px; }
        .sign td { width: 50%; text-align: center; font-size: 12px; vertical-align: bottom; }
        .line { border-top: 1px solid #111827; width: 220px; margin: 0 auto; padding-top: 4px; font-weight: bold; font-size: 13px; }
        .qr { position: absolute; right: 62px; bottom: 58px; width: 74px; text-align: center; font-family: 'DejaVu Sans', sans-serif; font-size: 7px; color: #6b7280; }
        .qr img { width: 74px; height: 74px; display: block; }
        .meta { position: absolute; left: 150px; right: 150px; bottom: 56px; font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #6b7280; text-align: center; }
    </style>
</head>
<body>
<div class="frame"></div>
<div class="inner">
    @if ($logo)
        <img src="{{ $logo }}" class="logo" alt="">
    @endif
    <div class="org">{{ $settings['org_name'] }}</div>
    <div class="org-sub">{{ $member->chapter->name }}</div>

    <div class="title">CERTIFICATE OF MEMBERSHIP</div>
    <div class="lead">This is to certify that</div>

    <div class="name">{{ $member->full_name }}</div>

    <div class="body">
        bearing Member No. <strong>{{ $member->member_no }}</strong>
        @if ($member->batch_name) of <strong>{{ $member->batch_name }}</strong>@endif,
        is a duly inducted member of {{ $settings['org_name'] }}
        @if ($member->initiated_at) since <strong>{{ $member->initiated_at->format('F d, Y') }}</strong>@endif,
        and is entitled to all the rights and privileges of membership.
        <br>Given this {{ $issuedAt->format('jS') }} day of {{ $issuedAt->format('F Y') }}.
    </div>

    <table class="sign">
        <tr>
            <td><div class="line">{{ $settings['secretary_name'] }}&nbsp;</div>Secretary</td>
            <td><div class="line">{{ $settings['president_name'] }}&nbsp;</div>President</td>
        </tr>
    </table>

</div>
<div class="qr"><img src="{{ $qrCode }}" alt="">Scan to verify</div>
<div class="meta">
    Document No. {{ $documentNo }} &middot; Verify at {{ $verificationUrl }} &middot; Code {{ $verificationCode }}
</div>
</body>
</html>

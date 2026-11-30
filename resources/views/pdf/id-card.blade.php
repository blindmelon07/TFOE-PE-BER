<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Member ID {{ $member->member_no }}</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #111827; }
        .card { width: 242px; height: 152px; position: relative; overflow: hidden; }
        .front { background: #fff; }
        .band { background: #213053; color: #fff; min-height: 30px; padding: 4px 8px; }
        .band .org { font-size: 7px; line-height: 1.15; font-weight: bold; text-transform: uppercase; letter-spacing: .3px; }
        .band .chapter { font-size: 6.5px; opacity: .9; margin-top: 1px; }
        .band img { height: 22px; float: right; }
        .body { width: 100%; padding: 6px 8px 0; }
        .body td { vertical-align: top; }
        .photo { width: 62px; height: 74px; border: 1px solid #d1d5db; background: #f3f4f6; text-align: center; font-size: 7px; color: #9ca3af; }
        .photo img { width: 62px; height: 74px; }
        .name { font-size: 10px; font-weight: bold; line-height: 1.2; }
        .label { font-size: 6px; color: #6b7280; text-transform: uppercase; margin-top: 4px; }
        .value { font-size: 8px; font-weight: bold; }
        .foot { position: absolute; bottom: 0; left: 0; right: 0; height: 12px; background: #9a7425; color: #fff; font-size: 6px; text-align: center; line-height: 12px; }
        .back { padding: 10px 12px; font-size: 7px; line-height: 1.5; page-break-before: always; }
        .back h4 { margin: 0 0 4px; font-size: 8px; }
        .notice { margin: 0 0 26px; }
        .sig { margin-top: 0; border-top: 1px solid #111827; width: 120px; text-align: center; padding-top: 2px; font-size: 7px; }
        .verify { margin-top: 8px; font-size: 6px; color: #374151; word-wrap: break-word; width: 150px; }
        .qr { position: absolute; right: 10px; bottom: 10px; width: 54px; text-align: center; font-size: 5px; color: #374151; }
        .qr img { width: 54px; height: 54px; display: block; }
    </style>
</head>
<body>
<div class="card front">
    <div class="band">
        @if ($logo)<img src="{{ $logo }}" alt="">@endif
        <div class="org">{{ $settings['org_name'] }}</div>
        <div class="chapter">{{ $member->chapter->name }}</div>
    </div>
    <table class="body">
        <tr>
            <td style="width: 66px;">
                <div class="photo">
                    @if ($photo)
                        <img src="{{ $photo }}" alt="">
                    @else
                        <br><br><br>NO PHOTO
                    @endif
                </div>
            </td>
            <td style="padding-left: 6px;">
                <div class="name">{{ $member->full_name }}</div>
                @if ($member->alias)<div style="font-size: 7px; color: #6b7280;">"{{ $member->alias }}"</div>@endif
                <div class="label">Member No.</div>
                <div class="value">{{ $member->member_no }}</div>
                <div class="label">Batch</div>
                <div class="value">{{ $member->batch_name ?? '—' }}</div>
                <div class="label">Valid until</div>
                <div class="value">{{ $validUntil?->format('M d, Y') }}</div>
            </td>
        </tr>
    </table>
    <div class="foot">MEMBER IDENTIFICATION CARD</div>
</div>

<div class="card back">
    <h4>IMPORTANT</h4>
    <p class="notice">
        This card is the property of {{ $settings['org_name'] }} and is non-transferable.
        If found, please return to {{ $settings['org_address'] ?: 'the organization' }}@if ($settings['org_phone']) or call {{ $settings['org_phone'] }}@endif.
    </p>
    <div class="sig">
        @if (filled($settings['president_name']))
            {{ $settings['president_name'] }}<br>
        @endif
        President
    </div>
    <div class="verify">ID {{ $documentNo }} &middot; Verify: {{ $verificationUrl }}</div>
    <div class="qr"><img src="{{ $qrCode }}" alt="">Scan to verify</div>
</div>
</body>
</html>

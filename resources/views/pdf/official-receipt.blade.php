<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Official Receipt {{ $payment->or_number }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #111827; }
        .head { width: 100%; border-bottom: 2px solid #111827; padding-bottom: 8px; }
        .head td { vertical-align: top; }
        .logo { height: 48px; }
        .org { font-size: 15px; font-weight: bold; text-transform: uppercase; }
        .muted { color: #6b7280; }
        .or { text-align: right; }
        .or .label { font-size: 13px; font-weight: bold; letter-spacing: 1px; }
        .or .number { font-size: 16px; color: #b91c1c; font-weight: bold; }
        .info { width: 100%; margin-top: 12px; }
        .info td { padding: 3px 0; }
        .info .k { width: 30%; color: #6b7280; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 14px; }
        table.items th { background: #f3f4f6; text-align: left; padding: 6px; border-bottom: 1px solid #d1d5db; font-size: 10px; text-transform: uppercase; }
        table.items td { padding: 6px; border-bottom: 1px solid #e5e7eb; }
        table.items tr.breakdown td { padding: 1px 6px; border-bottom: none; font-size: 9px; color: #4b5563; }
        table.items tr.breakdown td.name { padding-left: 18px; }
        table.items tr.breakdown-end td { padding-bottom: 6px; border-bottom: 1px solid #e5e7eb; }
        .num { text-align: right; }
        .total td { font-weight: bold; font-size: 13px; border-top: 2px solid #111827; border-bottom: none; }
        .sign { margin-top: 36px; width: 100%; }
        .sign td { text-align: center; width: 50%; }
        .line { border-top: 1px solid #111827; width: 170px; margin: 0 auto; padding-top: 3px; font-weight: bold; }
        .foot { width: 100%; margin-top: 22px; font-size: 8px; color: #6b7280; }
        .foot td { vertical-align: middle; }
        .foot img { width: 64px; height: 64px; }
    </style>
</head>
<body>
<table class="head">
    <tr>
        <td>
            @if ($logo)<img src="{{ $logo }}" class="logo" alt=""><br>@endif
            <div class="org">{{ $settings['org_name'] }}</div>
            <div class="muted">{{ $settings['org_address'] }}</div>
            <div class="muted">{{ $settings['org_email'] }} {{ $settings['org_phone'] }}</div>
        </td>
        <td class="or">
            <div class="label">OFFICIAL RECEIPT</div>
            <div class="number">{{ $payment->or_number }}</div>
            <div class="muted">{{ $payment->paid_at?->format('F d, Y h:i A') }}</div>
        </td>
    </tr>
</table>

<table class="info">
    <tr><td class="k">Received from</td><td><strong>{{ $member->full_name }}</strong></td></tr>
    <tr><td class="k">Member No.</td><td>{{ $member->member_no }} &middot; {{ $member->chapter->name }}</td></tr>
    <tr><td class="k">Payment reference</td><td>{{ $payment->reference_no }}</td></tr>
    <tr><td class="k">Payment method</td><td>{{ $payment->method?->label() ?? '—' }} ({{ $payment->channel->label() }})</td></tr>
    @if ($payment->paymongo_payment_id)
        <tr><td class="k">PayMongo ID</td><td>{{ $payment->paymongo_payment_id }}</td></tr>
    @endif
</table>

<table class="items">
    <thead>
    <tr><th>Billing</th><th>Description</th><th>Period</th><th class="num">Amount (PHP)</th></tr>
    </thead>
    <tbody>
    @foreach ($payment->items as $item)
        <tr>
            <td>{{ $item->billing->reference_no }}</td>
            <td>{{ $item->billing->description }}</td>
            <td>{{ $item->billing->period_label ?? '—' }}</td>
            <td class="num">{{ number_format($item->amount / 100, 2) }}</td>
        </tr>
        @php($breakdown = $item->billing->items)
        @if ($breakdown->isNotEmpty())
            @if ($item->amount === $item->billing->amount)
                @foreach ($breakdown as $line)
                    <tr class="breakdown {{ $loop->last ? 'breakdown-end' : '' }}">
                        <td></td>
                        <td class="name" colspan="2">{{ $line->name }}</td>
                        <td class="num">{{ number_format($line->amount / 100, 2) }}</td>
                    </tr>
                @endforeach
            @else
                <tr class="breakdown breakdown-end">
                    <td></td>
                    <td class="name" colspan="3">Partial payment toward a &#8369; {{ number_format($item->billing->amount / 100, 2) }} billing.</td>
                </tr>
            @endif
        @endif
    @endforeach
    <tr class="total">
        <td colspan="3">TOTAL AMOUNT RECEIVED</td>
        <td class="num">&#8369; {{ number_format($payment->amount / 100, 2) }}</td>
    </tr>
    </tbody>
</table>

@if ($payment->remarks)
    <p class="muted">Remarks: {{ $payment->remarks }}</p>
@endif

<table class="sign">
    <tr>
        <td><div class="line">{{ $payment->recorder?->name ?? 'System (online payment)' }}</div>Received by</td>
        <td><div class="line">{{ $settings['treasurer_name'] }}&nbsp;</div>Treasurer</td>
    </tr>
</table>

<table class="foot">
    <tr>
        <td style="width: 70px;"><img src="{{ $qrCode }}" alt=""></td>
        <td>
            {{ $documentNo }} &middot; This receipt was generated electronically.<br>
            Scan the code or visit {{ $verificationUrl }} to verify it.
        </td>
    </tr>
</table>
</body>
</html>

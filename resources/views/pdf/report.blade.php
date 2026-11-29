<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $report->title() }}</title>
    <style>
        @page { margin: 32px 28px 40px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #111827; }
        .head { width: 100%; border-bottom: 2px solid #111827; padding-bottom: 6px; margin-bottom: 8px; }
        .head td { vertical-align: bottom; }
        .org { font-size: 13px; font-weight: bold; text-transform: uppercase; }
        .title { font-size: 12px; font-weight: bold; margin-top: 2px; }
        .muted { color: #6b7280; }
        .right { text-align: right; }
        .summary { width: 100%; margin-bottom: 8px; border-collapse: collapse; }
        .summary td { border: 1px solid #e5e7eb; padding: 4px 6px; }
        .summary .label { color: #6b7280; font-size: 8px; text-transform: uppercase; }
        .summary .value { font-size: 11px; font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #f3f4f6; border-bottom: 1px solid #9ca3af; padding: 4px; text-align: left; font-size: 8px; text-transform: uppercase; }
        table.data td { border-bottom: 1px solid #e5e7eb; padding: 3px 4px; }
        table.data tr:nth-child(even) td { background: #fafafa; }
        .footer { position: fixed; bottom: -24px; left: 0; right: 0; font-size: 8px; color: #6b7280; }
    </style>
</head>
<body>
@php
    $format = function ($value, ?string $type) {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($type) {
            'money' => number_format($value / 100, 2),
            'number' => number_format((float) $value),
            'date' => \Illuminate\Support\Carbon::parse($value)->format('M d, Y'),
            'datetime' => \Illuminate\Support\Carbon::parse($value)->format('M d, Y h:i A'),
            default => $value,
        };
    };
@endphp

<table class="head">
    <tr>
        <td>
            <div class="org">{{ $settings['org_name'] }}</div>
            <div class="title">{{ $report->title() }}</div>
            <div class="muted">{{ $report->filterSummary() }}</div>
        </td>
        <td class="right muted">
            Generated {{ now()->format('M d, Y h:i A') }}<br>
            by {{ $generatedBy }}
        </td>
    </tr>
</table>

@if (count($summary) > 0)
    <table class="summary">
        <tr>
            @foreach ($summary as $item)
                <td>
                    <div class="label">{{ $item['label'] }}</div>
                    <div class="value">{{ ($item['format'] ?? null) === 'money' ? '₱ ' : '' }}{{ $format($item['value'], $item['format'] ?? null) }}</div>
                </td>
            @endforeach
        </tr>
    </table>
@endif

<table class="data">
    <thead>
    <tr>
        @foreach ($report->columns() as $column)
            <th class="{{ ($column['align'] ?? null) === 'right' ? 'right' : '' }}">{{ $column['label'] }}</th>
        @endforeach
    </tr>
    </thead>
    <tbody>
    @forelse ($rows as $row)
        <tr>
            @foreach ($report->columns() as $column)
                <td class="{{ ($column['align'] ?? null) === 'right' ? 'right' : '' }}">{{ $format($row[$column['key']] ?? null, $column['format'] ?? null) }}</td>
            @endforeach
        </tr>
    @empty
        <tr><td colspan="{{ count($report->columns()) }}" class="muted">No records found.</td></tr>
    @endforelse
    </tbody>
</table>

<div class="footer">{{ $settings['org_name'] }} &middot; {{ $report->title() }} &middot; Confidential</div>

</body>
</html>

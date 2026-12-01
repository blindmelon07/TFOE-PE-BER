<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Letter of Intent</title>
    <style>
        @page { margin: 150px 60px 60px 72px; }
        body { font-family: 'DejaVu Serif', serif; font-size: 10.5px; color: #111; line-height: 1.35; }
        header { position: fixed; top: -130px; left: 0; right: 0; }
        .masthead { width: 100%; border-collapse: collapse; }
        .masthead td { text-align: center; vertical-align: middle; }
        .masthead .side { width: 90px; }
        .masthead img { max-height: 60px; max-width: 84px; }
        .masthead .org { font-size: 12px; font-weight: bold; }
        .masthead .line { font-size: 9.5px; font-weight: bold; }
        .masthead .motto { font-size: 9.5px; color: #c00; font-style: italic; font-weight: bold; }
        .masthead .city { font-size: 9.5px; }
        .district { text-align: center; font-size: 16px; font-weight: bold; color: #4472c4; border-bottom: 1px solid #555; padding: 4px 0 3px; margin-top: 4px; }
        .form-no { text-align: right; font-size: 8px; font-style: italic; }
        .date { font-weight: bold; margin: 4px 0 14px; }
        table.addressee { border-collapse: collapse; margin-bottom: 6px; }
        table.addressee td { vertical-align: top; padding: 0 0 8px; }
        table.addressee .label { width: 60px; font-weight: bold; }
        .name { font-weight: bold; }
        .subject { border-bottom: 1px solid #555; padding-bottom: 2px; margin: 4px 0 12px; }
        p { margin: 0 0 10px; text-align: justify; }
        ol { margin: 0 0 10px 18px; padding: 0 0 0 14px; }
        ol li { margin: 0; }
        .closing { margin-top: 12px; }
        .signer { margin-top: 34px; }
        table.signatures { width: 100%; border-collapse: collapse; margin-top: 26px; page-break-inside: avoid; }
        table.signatures td { width: 50%; vertical-align: top; text-align: center; }
        table.signatures .caption { text-align: left; margin-bottom: 34px; }
        .approved { text-align: center; margin-top: 22px; page-break-inside: avoid; }
        .approved .caption { margin-bottom: 34px; }
        .blank { display: inline-block; width: 200px; border-bottom: 1px solid #111; }
    </style>
</head>
<body>
@php
    $name = fn (array $signatory): string => $signatory['name'] !== null ? e($signatory['name']) : '<span class="blank">&nbsp;</span>';
@endphp
<header>
    <table class="masthead">
        <tr>
            <td class="side">@if ($flag)<img src="{{ $flag }}" alt="">@endif</td>
            <td>
                <div class="org">THE FRATERNAL ORDER OF EAGLES</div>
                <div class="line">(Philippine Eagles)</div>
                <div class="line">First Philippine-Born Fraternal Socio-Civic Organization</div>
                <div class="motto">"Service Through Strong Brotherhood"</div>
                <div class="city">Quezon City, Philippines</div>
            </td>
            <td class="side">@if ($logo)<img src="{{ $logo }}" alt="">@endif</td>
        </tr>
    </table>
    <div class="district">{{ $content['district'] }}</div>
</header>

<div class="form-no">TFOE(PE) Form 2</div>
<div class="date">{{ $content['date'] }}</div>

<table class="addressee">
    <tr>
        <td class="label">FOR&nbsp;&nbsp;:</td>
        <td><span class="name">{!! $name($content['for']) !!}</span><br>{!! implode('<br>', array_map('e', $content['for']['lines'])) !!}</td>
    </tr>
    @foreach ($content['thru'] as $index => $signatory)
        <tr>
            <td class="label">{{ $index === 0 ? 'THRU:' : '' }}</td>
            <td><span class="name">{!! $name($signatory) !!}</span><br>{!! implode('<br>', array_map('e', $signatory['lines'])) !!}</td>
        </tr>
    @endforeach
</table>

<div class="subject"><strong>SUBJECT:</strong>&nbsp;&nbsp;&nbsp;&nbsp;LETTER OF INTENT</div>

<p>{{ $content['salutation'] }}</p>

@foreach ($content['blocks'] as $block)
    @if ($block['type'] === 'list')
        <ol>
            @foreach ($block['items'] as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ol>
    @else
        <p>{{ $block['text'] }}</p>
    @endif
@endforeach

<div class="closing">Fraternally yours,</div>
<div class="signer">
    <span class="name">{!! $name($content['signer']) !!}</span><br>
    {!! implode('<br>', array_map('e', $content['signer']['lines'])) !!}
</div>

<table class="signatures">
    <tr>
        <td>
            <div class="caption">Endorsed by:</div>
            <span class="name">{!! $name($content['endorsedBy']) !!}</span><br>
            {!! implode('<br>', array_map('e', $content['endorsedBy']['lines'])) !!}
        </td>
        <td>
            <div class="caption">Noted by:</div>
            <span class="name">{!! $name($content['notedBy']) !!}</span><br>
            {!! implode('<br>', array_map('e', $content['notedBy']['lines'])) !!}
        </td>
    </tr>
</table>

<div class="approved">
    <div class="caption">Approved by:</div>
    <span class="name">{!! $name($content['approvedBy']) !!}</span><br>
    {!! implode('<br>', array_map('e', $content['approvedBy']['lines'])) !!}
</div>
</body>
</html>

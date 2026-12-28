<!DOCTYPE html>
<html lang="fil">
<head>
    <meta charset="utf-8">
    <title>Member portal registration</title>
    <style>
        @page { margin: 0; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #131c33; text-align: center; }
        .poster { page-break-after: always; }
        .poster:last-child { page-break-after: auto; }
        .head { background: #131c33; color: #ffffff; padding: 34px 40px 28px; }
        .head img { height: 105px; }
        .org { font-size: 17px; margin-top: 8px; }
        .club { font-size: 27px; font-weight: bold; margin-top: 4px; }
        h1 { font-size: 34px; margin: 28px 40px 6px; }
        .lead { font-size: 16px; color: #475569; margin: 0 70px 18px; }
        .qr { width: 330px; height: 330px; }
        .site { font-size: 18px; font-weight: bold; margin: 10px 0 20px; }
        table { margin: 0 auto; width: 600px; text-align: left; font-size: 16px; }
        td { padding: 6px; vertical-align: top; }
        .no { width: 26px; font-weight: bold; color: #335194; }
        .foot { font-size: 13px; color: #475569; margin-top: 18px; }
    </style>
</head>
<body>
@foreach ($posters as $poster)
    <div class="poster">
        <div class="head">
            @if ($logo)<img src="{{ $logo }}" alt="">@endif
            <div class="org">{{ $orgName }}</div>
            <div class="club">{{ $poster['club'] }}</div>
        </div>
        <h1>Mag-register sa Member Portal</h1>
        <p class="lead">Tingnan ang iyong dues, resibo, documents at announcements gamit ang iyong phone.</p>
        <img class="qr" src="{{ $poster['qr'] }}" alt="">
        <div class="site">{{ $site }}</div>
        <table>
            <tr><td class="no">1</td><td>I-scan ang QR code gamit ang phone camera.</td></tr>
            <tr><td class="no">2</td><td>Ilagay ang iyong detalye at gumawa ng password.</td></tr>
            <tr><td class="no">3</td><td>Hintayin ang approval ng club secretary, tapos mag-sign in.</td></tr>
        </table>
        <p class="foot">May tanong? Lumapit sa iyong club secretary.</p>
    </div>
@endforeach
</body>
</html>

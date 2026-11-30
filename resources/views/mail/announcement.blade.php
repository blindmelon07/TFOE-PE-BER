<x-mail::message>
# {{ $announcement->title }}

Hi {{ $member->full_name }},

{!! nl2br(e($announcement->body)) !!}

<x-mail::button :url="$portalUrl">
View in the member portal
</x-mail::button>

From {{ $host }}<br>
{{ $orgName }}
</x-mail::message>

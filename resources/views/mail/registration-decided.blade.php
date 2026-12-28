<x-mail::message>
# {{ $approved ? 'Your account is ready' : 'We could not approve your registration' }}

Hi {{ $registration->first_name }},

@if ($approved)
{{ $clubName }} approved your registration. Sign in with this email address and the password you chose when you registered.

<x-mail::button :url="$url">
Sign in
</x-mail::button>
@else
{{ $clubName }} could not approve your registration for this reason:

{{ $registration->decision_note }}

Please contact your club secretary if you have questions. You can register again with corrected details.

<x-mail::button :url="$url">
Register again
</x-mail::button>
@endif

{{ $orgName }}
</x-mail::message>

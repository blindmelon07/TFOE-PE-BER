<x-mail::message>
# Friendly reminder

Hi {{ $member->full_name }},

@if ($overdue->isNotEmpty())
You have overdue dues with a total balance of **₱{{ $overdueTotal }}**.

<x-mail::table>
| Reference | Description | Was due | Balance |
|:--|:--|:--|--:|
@foreach ($overdue as $billing)
| {{ $billing->reference_no }} | {{ $billing->description }} {{ $billing->period_label ? '('.$billing->period_label.')' : '' }} | {{ $billing->due_date?->format('M d, Y') }} | ₱{{ number_format($billing->balance / 100, 2) }} |
@endforeach
</x-mail::table>
@endif

@if ($upcoming->isNotEmpty())
{{ $overdue->isNotEmpty() ? 'You also have' : 'You have' }} dues coming up with a total of **₱{{ $upcomingTotal }}**.

<x-mail::table>
| Reference | Description | Due | Balance |
|:--|:--|:--|--:|
@foreach ($upcoming as $billing)
| {{ $billing->reference_no }} | {{ $billing->description }} {{ $billing->period_label ? '('.$billing->period_label.')' : '' }} | {{ $billing->due_date?->format('M d, Y') ?? '—' }} | ₱{{ number_format($billing->balance / 100, 2) }} |
@endforeach
</x-mail::table>
@endif

You can pay online with GCash, Maya, card, or QRPh through the member portal.

<x-mail::button :url="$payUrl">
Pay now
</x-mail::button>

If you already paid, please disregard this message.

{{ $orgName }}
</x-mail::message>

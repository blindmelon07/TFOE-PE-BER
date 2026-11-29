<x-mail::message>
# Friendly reminder

Hi {{ $member->full_name }},

You have overdue billings with a total balance of **₱{{ $total }}**.

<x-mail::table>
| Reference | Description | Due | Balance |
|:--|:--|:--|--:|
@foreach ($billings as $billing)
| {{ $billing->reference_no }} | {{ $billing->description }} {{ $billing->period_label ? '('.$billing->period_label.')' : '' }} | {{ $billing->due_date?->format('M d, Y') }} | ₱{{ number_format($billing->balance / 100, 2) }} |
@endforeach
</x-mail::table>

You can pay online with GCash, Maya, card, or QRPh through the member portal.

<x-mail::button :url="$payUrl">
Pay now
</x-mail::button>

If you already paid, please disregard this message.

{{ $orgName }}
</x-mail::message>

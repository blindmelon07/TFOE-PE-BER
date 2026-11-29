<x-mail::message>
# Payment received

Hi {{ $memberName }},

Thank you! We received your payment of **₱{{ $amount }}**.

<x-mail::table>
| Detail | Value |
|:--|:--|
| OR Number | {{ $payment->or_number }} |
| Reference | {{ $payment->reference_no }} |
| Method | {{ $payment->method?->label() ?? '—' }} |
| Date | {{ $payment->paid_at?->format('M d, Y h:i A') }} |
</x-mail::table>

Your official receipt is attached to this email. You can also download it any time from the member portal.

<x-mail::button :url="$portalUrl">
View my payments
</x-mail::button>

{{ $orgName }}
</x-mail::message>

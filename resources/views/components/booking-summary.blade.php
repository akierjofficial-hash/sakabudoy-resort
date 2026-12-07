@props(['booking', 'staff' => false])

@php($zone = \App\Support\BookingWindow::TIMEZONE)
<dl class="booking-summary">
    <dt>Status</dt><dd>@if ($staff)<x-staff.chip :status="$booking->status">{{ ucfirst($booking->status) }}</x-staff.chip>@else{{ ucfirst($booking->status) }}@endif</dd>
    <dt>Start (Philippine time)</dt><dd>{{ $booking->starts_at->setTimezone($zone)->format('M j, Y, g:i A') }}</dd>
    <dt>End (Philippine time)</dt><dd>{{ $booking->ends_at->setTimezone($zone)->format('M j, Y, g:i A') }}</dd>
    <dt>Party size</dt><dd>{{ $booking->party_size }}</dd>
</dl>

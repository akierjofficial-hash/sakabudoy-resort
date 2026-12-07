@props(['booking'])

@if ($booking->guest)
    <p>{{ $booking->guest->name }} ({{ $booking->guest->email }}) · Website</p>
@else
    <p>{{ $booking->offline_guest_name }} ({{ $booking->offline_guest_contact }}) · {{ \App\Models\BookingRequest::OFFLINE_SOURCES[$booking->source] ?? ucfirst($booking->source) }}</p>
@endif

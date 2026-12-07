@props(['bookings'])

@if ($bookings->hasPages())
    <nav class="booking-action booking-pagination" aria-label="Request pages">
        @if ($bookings->previousPageUrl())
            <a class="text-link" href="{{ $bookings->previousPageUrl() }}">Previous</a>
        @endif
        @if ($bookings->nextPageUrl())
            <a class="text-link" href="{{ $bookings->nextPageUrl() }}">Next</a>
        @endif
    </nav>
@endif

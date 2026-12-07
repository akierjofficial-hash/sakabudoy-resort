@props(['booking', 'keepQueue' => false])

<div class="booking-toolbar">
    <form method="post" action="{{ route('staff.bookings.confirm', $booking) }}" data-staff-action @if ($keepQueue) data-staff-refresh-list @endif>
        @csrf
        <x-staff.button type="submit">Confirm</x-staff.button>
    </form>
    <x-staff.button variant="ghost" :href="route('staff.bookings.review-action', [$booking, 'decline'])">Decline</x-staff.button>
</div>

@extends('layouts.staff')

@section('heading', 'Booking #'.$booking->id)

@section('subtitle', 'Review booking details, manage the reservation and see staff activity.')

@section('page-actions')
    <x-staff.button variant="ghost" :href="route('staff.bookings.index', ['status' => $booking->status])">Back to bookings</x-staff.button>
@endsection

@section('booking-content')
    @php($zone = \App\Support\BookingWindow::TIMEZONE)
    <x-staff.card>
        <h2>{{ $booking->space->name }}</h2>
        <x-booking-staff-guest :booking="$booking" />
        <x-booking-summary :booking="$booking" staff />
        @if ($booking->status === \App\Models\BookingRequest::PENDING)
            <x-booking-review-actions :booking="$booking" />
        @elseif ($booking->status === \App\Models\BookingRequest::CONFIRMED)
            <x-staff.button variant="ghost" :href="route('staff.bookings.review-action', [$booking, 'cancel'])">Cancel reservation</x-staff.button>
        @endif
    </x-staff.card>

    @if ($booking->status === \App\Models\BookingRequest::CONFIRMED)
        <x-staff.card class="booking-action">
            <h2>Reschedule in {{ $booking->space->name }}</h2>
            <form class="booking-form" method="post" action="{{ route('staff.bookings.reschedule', $booking) }}" data-staff-action>
                @csrf
                <x-booking-times prefix="reschedule"
                    :starts-at="$booking->starts_at->setTimezone($zone)->format('Y-m-d\TH:i')"
                    :ends-at="$booking->ends_at->setTimezone($zone)->format('Y-m-d\TH:i')" />
                <x-staff.button type="submit">Save new times</x-staff.button>
            </form>
        </x-staff.card>
    @endif

    <x-staff.card class="booking-action">
    <h2>Staff activity</h2>
    @if ($booking->events->isNotEmpty())
    <ul class="staff-preview">
        @foreach ($booking->events as $event)
            <x-staff.row as="li">
                <p><strong>{{ $event->action === 'offline_created' ? 'Offline reservation confirmed' : ucfirst($event->action) }}</strong>
                    by {{ $event->actor->name }} on {{ $event->occurred_at->setTimezone($zone)->format('M j, Y, g:i A') }} (Philippine time)
                </p>
                @if ($event->previous_starts_at)
                    <p>Previous window: {{ $event->previous_starts_at->setTimezone($zone)->format('M j, Y, g:i A') }} to
                        {{ $event->previous_ends_at->setTimezone($zone)->format('M j, Y, g:i A') }}</p>
                    <p>New window: {{ $event->starts_at->setTimezone($zone)->format('M j, Y, g:i A') }} to
                        {{ $event->ends_at->setTimezone($zone)->format('M j, Y, g:i A') }}</p>
                @endif
            </x-staff.row>
        @endforeach
    </ul>
    @else
        <x-staff.empty compact title="No staff actions yet" />
    @endif
    </x-staff.card>
@endsection

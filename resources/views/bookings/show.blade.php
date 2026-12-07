@extends('layouts.booking')

@section('heading', 'Booking request #'.$booking->id)

@section('booking-content')
    <div class="booking-detail">
        <div class="section-copy">
            @if ($booking->status === \App\Models\BookingRequest::PENDING)
                <p>Your request is pending review. The resort still needs to confirm availability.</p>
            @endif
            <x-public.button variant="secondary" :href="route('my-bookings.index')">View my requests</x-public.button>
        </div>
        <x-public.card as="aside" class="booking-panel" icon="calendar" aria-label="Booking summary">
            <h2>{{ $booking->space->name }}</h2>
            <x-booking-summary :booking="$booking" />
        </x-public.card>
    </div>
@endsection

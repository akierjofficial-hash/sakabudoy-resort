@extends('layouts.staff')

@section('heading', ($action === 'cancel' ? 'Cancel reservation' : 'Decline request').' #'.$booking->id)

@section('subtitle', 'Review the reservation before confirming this change.')

@section('booking-content')
    <x-staff.card>
        <h2>{{ $booking->space->name }}</h2>
        <x-booking-summary :booking="$booking" staff />
        <p>{{ $action === 'cancel' ? 'Cancelling releases the reserved window.' : 'Declining closes this pending request.' }}</p>
        <form method="post" action="{{ route('staff.bookings.'.$action, $booking) }}" data-staff-action class="booking-toolbar booking-action">
            @csrf
            <input type="hidden" name="confirm" value="1">
            <x-staff.button type="submit" variant="accent">{{ $action === 'cancel' ? 'Confirm cancellation' : 'Confirm decline' }}</x-staff.button>
            <a class="text-link" href="{{ route('staff.bookings.show', $booking) }}">Keep booking</a>
        </form>
    </x-staff.card>
@endsection

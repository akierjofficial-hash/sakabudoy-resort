@extends('layouts.booking')

@section('heading', 'My booking requests')

@section('booking-content')
    <x-public.booking-action variant="secondary" :href="route('availability')">Browse availability</x-public.booking-action>
    <ul class="booking-list">
        @forelse ($bookings as $booking)
            <x-public.card as="li" class="booking-panel" icon="calendar">
                <h2><a href="{{ route('my-bookings.show', $booking) }}">{{ $booking->space->name }}</a></h2>
                <x-booking-summary :booking="$booking" />
            </x-public.card>
        @empty
            <x-public.card as="li" class="booking-panel" icon="calendar"><p>You haven’t submitted any booking requests yet.</p></x-public.card>
        @endforelse
    </ul>
    <x-booking-pagination :bookings="$bookings" />
@endsection

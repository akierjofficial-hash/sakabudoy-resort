@extends('layouts.staff')

@section('heading', 'Record offline reservation')

@section('subtitle', 'Add a Messenger, phone or walk-in reservation to the calendar.')

@section('page-actions')
    <x-staff.button variant="ghost" :href="route('staff.bookings.index')">Back to bookings</x-staff.button>
@endsection

@section('booking-content')
    @if ($spaces->isEmpty())
        <x-staff.card><x-staff.empty compact title="No active spaces" icon="spaces"><p>There are no active spaces to reserve.</p></x-staff.empty></x-staff.card>
    @else
        <x-staff.card>
            <form class="booking-form" method="post" action="{{ route('staff.bookings.offline.store') }}" data-staff-action>
                @csrf
                <div class="booking-fields">
                    <x-staff.field for-id="offline-guest-name" label="Guest name">
                        <input id="offline-guest-name" name="offline_guest_name" value="{{ is_string(old('offline_guest_name')) ? old('offline_guest_name') : '' }}" maxlength="255" required>
                    </x-staff.field>
                    <x-staff.field for-id="offline-contact" label="Phone, email, or Messenger contact">
                        <input id="offline-contact" name="offline_guest_contact" value="{{ is_string(old('offline_guest_contact')) ? old('offline_guest_contact') : '' }}" maxlength="255" required>
                    </x-staff.field>
                    <x-staff.field for-id="offline-source" label="Booking source" icon="chevron">
                        <select id="offline-source" name="source" required>
                            <option value="">Choose a source</option>
                            @foreach (\App\Models\BookingRequest::OFFLINE_SOURCES as $source => $label)
                                <option value="{{ $source }}" @selected($source === old('source'))>{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-staff.field>
                    <x-staff.field for-id="offline-space" label="Space" icon="chevron">
                        <select id="offline-space" name="bookable_space_id" required>
                            <option value="">Choose a space</option>
                            @foreach ($spaces as $space)
                                <option value="{{ $space->id }}" @selected((string) $space->id === old('bookable_space_id'))>{{ $space->name }} ({{ $space->capacityLabel() }})</option>
                            @endforeach
                        </select>
                    </x-staff.field>
                    <x-staff.field for-id="offline-party-size" label="Party size">
                        <input id="offline-party-size" name="party_size" type="number" min="1" value="{{ is_scalar(old('party_size')) ? old('party_size') : '' }}" required>
                    </x-staff.field>
                </div>
                <x-booking-times prefix="offline" />
                <x-staff.button type="submit">Confirm offline reservation</x-staff.button>
            </form>
        </x-staff.card>
    @endif
@endsection

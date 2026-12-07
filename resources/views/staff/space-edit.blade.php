@extends('layouts.staff')

@section('heading')
    {{ $space->name }}
@endsection

@section('subtitle', 'Update space details and review its remaining schedule.')

@section('page-actions')
    <x-staff.button variant="ghost" :href="route('staff.spaces.index')">Bookable spaces</x-staff.button>
@endsection

@section('booking-content')
    @php($zone = \App\Support\BookingWindow::TIMEZONE)
    @php($hasConflicts = $reservations->isNotEmpty() || $blocks->isNotEmpty())
    <div class="staff-overview">
        <x-staff.card aria-labelledby="space-details-heading">
            <h2 id="space-details-heading">Space details</h2>
            <p>{{ ucfirst($space->type) }} · <x-staff.chip :status="$space->is_active ? 'active' : 'inactive'">{{ $space->is_active ? 'Active' : 'Inactive' }}</x-staff.chip></p>
            <form class="booking-form" method="post" action="{{ route('staff.spaces.update', $space) }}" data-staff-action>
                @csrf
                @method('PATCH')
                <x-staff.field for-id="space-name" label="Space name">
                    <input id="space-name" name="name" maxlength="255" value="{{ is_string(old('name')) ? old('name') : $space->name }}" required>
                </x-staff.field>
                <x-staff.field for-id="space-capacity" label="Capacity">
                    <input id="space-capacity" name="capacity" type="number" min="1" max="2147483647" value="{{ old('capacity', $space->capacity) }}" @required($space->type !== 'cottage')>
                </x-staff.field>
                @if ($space->type === 'cottage')<small>Leave capacity blank for no fixed guest limit.</small>@endif
                <x-staff.button type="submit">Save space</x-staff.button>
            </form>
        </x-staff.card>

        <x-staff.card aria-labelledby="space-availability-heading">
            <h2 id="space-availability-heading">Public availability</h2>
            @if (!$space->is_active)
                <p>Reactivate this space to list it on public Availability and accept new requests.</p>
                <form class="booking-action" method="post" action="{{ route('staff.spaces.reactivate', $space) }}" data-staff-action>
                    @csrf
                    <x-staff.button type="submit">Reactivate space</x-staff.button>
                </form>
            @elseif ($hasConflicts)
                <p>Resolve the confirmed bookings and calendar blocks listed below before deactivating this space.</p>
            @else
                <p>Deactivating removes this space from public Availability. Staff can still review existing Pending requests.</p>
                <form class="booking-action" method="post" action="{{ route('staff.spaces.deactivate', $space) }}" data-staff-action>
                    @csrf
                    <x-staff.button type="submit" variant="ghost">Deactivate space</x-staff.button>
                </form>
            @endif
        </x-staff.card>
    </div>

    @if ($hasConflicts)
        <x-staff.card class="booking-action" aria-labelledby="remaining-schedule-heading">
            <h2 id="remaining-schedule-heading">Schedule with time remaining</h2>
            <ul class="staff-preview">
                @foreach ($reservations as $booking)
                    <x-staff.row as="li">
                        <a href="{{ route('staff.bookings.show', $booking) }}">Confirmed booking #{{ $booking->id }}</a>
                        <span>{{ $booking->party_size }} guests · {{ $booking->starts_at->setTimezone($zone)->format('M j, Y, g:i A') }}
                            to {{ $booking->ends_at->setTimezone($zone)->format('M j, Y, g:i A') }} (Philippine time)</span>
                    </x-staff.row>
                @endforeach
                @foreach ($blocks as $block)
                    <x-staff.row as="li">
                        <a href="{{ route('staff.blocks.index') }}">Calendar block #{{ $block->id }} · {{ \App\Models\CalendarBlock::REASONS[$block->reason] }}</a>
                        <span>{{ $block->starts_at->setTimezone($zone)->format('M j, Y, g:i A') }}
                            to {{ $block->ends_at->setTimezone($zone)->format('M j, Y, g:i A') }} (Philippine time)</span>
                    </x-staff.row>
                @endforeach
            </ul>
        </x-staff.card>
    @endif
@endsection

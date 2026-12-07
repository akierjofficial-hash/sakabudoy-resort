@extends('layouts.staff')

@section('heading', 'Schedule')
@section('subtitle', 'See confirmed reservations and calendar blocks by space.')

@section('page-actions')
    <x-staff.button variant="ghost" icon="lock" :href="route('staff.blocks.index')">Block time</x-staff.button>
    <x-staff.button icon="plus" :href="route('staff.bookings.offline.create')">Record offline reservation</x-staff.button>
@endsection

@section('booking-content')
    <div class="staff-schedule" data-staff-region>
        <x-staff.card class="staff-schedule-controls">
            <nav aria-label="Schedule day" class="staff-schedule-day-links">
                <x-staff.button variant="ghost" :href="route('staff.schedule', ['date' => $day->subDay()->toDateString()])">Previous day</x-staff.button>
                <x-staff.button variant="ghost" :href="$todayUrl">Today</x-staff.button>
                <x-staff.button variant="ghost" :href="route('staff.schedule', ['date' => $day->addDay()->toDateString()])">Next day</x-staff.button>
            </nav>
            <form class="booking-form staff-schedule-filter" method="get" action="{{ route('staff.schedule') }}" data-staff-filter>
                <x-staff.field for-id="schedule-date" label="Schedule date" icon="calendar">
                    <input id="schedule-date" type="date" name="date" value="{{ $day->toDateString() }}" required>
                </x-staff.field>
                <x-staff.button variant="accent" type="submit">Go to date</x-staff.button>
            </form>
        </x-staff.card>

        <p class="staff-schedule-date"><time datetime="{{ $day->toDateString() }}">{{ $day->format('l, F j, Y') }}</time> · Philippine time</p>
        @forelse ($schedules as $schedule)
            <x-staff.card as="section" aria-labelledby="schedule-space-{{ $schedule['space']->id }}">
                <h2 id="schedule-space-{{ $schedule['space']->id }}">{{ $schedule['space']->name }}</h2>
                @if (!$schedule['space']->is_active)
                    <x-staff.chip status="inactive">Inactive space</x-staff.chip>
                @endif

                @if ($schedule['entries']->isEmpty())
                    <p>No reservations or blocks</p>
                @else
                    <ul class="staff-preview">
                        @foreach ($schedule['entries'] as $entry)
                            @php
                                $start = $entry->starts_at->setTimezone($zone);
                                $end = $entry->ends_at->setTimezone($zone);
                                $reservation = $entry instanceof \App\Models\BookingRequest;
                            @endphp
                            <x-staff.row as="li" class="staff-schedule-entry">
                                <a href="{{ $reservation ? route('staff.bookings.show', $entry) : route('staff.blocks.index', ['block' => $entry->id]) }}">
                                    {{ $reservation ? 'Reservation' : 'Calendar block' }} #{{ $entry->id }}
                                </a>
                                <p>
                                    <time datetime="{{ $start->toIso8601String() }}">{{ $start->format('M j, g:i A') }}</time>
                                    to <time datetime="{{ $end->toIso8601String() }}">{{ $end->format('M j, g:i A') }}</time>
                                </p>
                            </x-staff.row>
                        @endforeach
                    </ul>
                @endif
            </x-staff.card>
        @empty
            <x-staff.card><x-staff.empty compact icon="spaces" title="No spaces to show for this day" /></x-staff.card>
        @endforelse
    </div>
@endsection

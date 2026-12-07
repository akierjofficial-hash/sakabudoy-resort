@extends('layouts.staff')

@section('heading', 'Bookings')
@section('subtitle', 'Review guest requests, confirm stays and keep your calendar in order.')

@section('page-actions')
    <x-staff.button variant="ghost" icon="lock" :href="route('staff.blocks.index')">Block time</x-staff.button>
    <x-staff.button icon="plus" :href="route('staff.bookings.offline.create')">Record offline reservation</x-staff.button>
@endsection

@section('booking-content')
    @php($activeFilters = array_filter($filters, fn ($value) => $value !== null && $value !== ''))
    <x-staff.card class="staff-queue" aria-label="Booking queue" data-staff-region>
        <x-staff.tabs aria-label="Booking status">
            @foreach ($statusCounts as $filter => $count)
                <a href="{{ route('staff.bookings.index', ['status' => $filter] + $activeFilters) }}"
                   @if ($filter === $status) aria-current="page" @endif>
                    {{ ucfirst($filter) }} <span class="staff-tab-count">{{ number_format($count) }}</span>
                </a>
            @endforeach
        </x-staff.tabs>
        <form class="staff-filters booking-form" method="get" action="{{ route('staff.bookings.index') }}" data-staff-filter>
            <input type="hidden" name="status" value="{{ $status }}">
            <x-staff.field for-id="queue-search" label="Search" icon="search">
                <input id="queue-search" name="q" type="search" maxlength="120" placeholder="Booking number or guest name" value="{{ $filters['q'] ?? '' }}">
            </x-staff.field>
            <x-staff.field for-id="queue-space" label="Space" icon="chevron">
                <select id="queue-space" name="space">
                    <option value="">All spaces</option>
                    @foreach ($spaces as $space)
                        <option value="{{ $space->id }}" @selected((string) $space->id === (string) ($filters['space'] ?? ''))>{{ $space->name }}</option>
                    @endforeach
                </select>
            </x-staff.field>
            <x-staff.field for-id="queue-date" label="Booking date" icon="calendar">
                <input id="queue-date" name="date" type="date" value="{{ $filters['date'] ?? '' }}">
            </x-staff.field>
            <div class="staff-filter-actions">
                <x-staff.button variant="accent" type="submit">Apply filters</x-staff.button>
                @if ($activeFilters)
                    <a class="text-link" href="{{ route('staff.bookings.index', ['status' => $status]) }}">Clear</a>
                @endif
            </div>
        </form>

        @if ($bookings->isEmpty())
            <x-staff.empty :title="$activeFilters ? 'No matching bookings' : 'No '.$status.' bookings'">
                @if ($activeFilters)
                    <p>No {{ $status }} bookings match these filters. Clear the filters or try a different search.</p>
                @elseif ($status === \App\Models\BookingRequest::PENDING)
                    <p>New guest requests will land here for you to confirm or decline. Taking a call or walk-in? Add it straight to the calendar.</p>
                @else
                    <p>{{ ucfirst($status) }} bookings will appear here as staff update reservation statuses.</p>
                @endif
                <x-slot:actions>
                    <x-staff.button variant="ghost" icon="plus" :href="route('staff.bookings.offline.create')">Record offline reservation</x-staff.button>
                </x-slot:actions>
            </x-staff.empty>
        @else
            @php($zone = \App\Support\BookingWindow::TIMEZONE)
            <x-staff.table :caption="ucfirst($status).' bookings, Philippine time'">
                <x-slot:head>
                    <th scope="col">Booking</th><th scope="col">Guest</th><th scope="col">Space</th>
                    <th scope="col">Booking window <small>Philippine time</small></th>
                    <th scope="col">Source</th><th scope="col">Status</th><th scope="col">Actions</th>
                </x-slot:head>
                    @foreach ($bookings as $booking)
                        <x-staff.row>
                            <td role="cell"><a href="{{ route('staff.bookings.show', $booking) }}">#{{ $booking->id }}</a></td>
                            <td role="cell">
                                <span class="staff-guest-name">{{ $booking->guest?->name ?? $booking->offline_guest_name }}</span>
                                <small>{{ $booking->guest?->email ?? $booking->offline_guest_contact }}</small>
                            </td>
                            <td role="cell"><span class="staff-cell-label">Space</span>{{ $booking->space->name }}</td>
                            <td role="cell"><span class="staff-cell-label">Booking window · Philippine time</span>
                                {{ $booking->starts_at->setTimezone($zone)->format('M j, Y, g:i A') }}
                                <small>to {{ $booking->ends_at->setTimezone($zone)->format('M j, Y, g:i A') }}</small>
                            </td>
                            <td role="cell"><span class="staff-cell-label">Source</span>{{ \App\Models\BookingRequest::OFFLINE_SOURCES[$booking->source] ?? ucfirst($booking->source) }}</td>
                            <td role="cell"><x-staff.chip :status="$booking->status">{{ ucfirst($booking->status) }}</x-staff.chip></td>
                            <td role="cell">
                                @if ($status === \App\Models\BookingRequest::PENDING)
                                    <x-booking-review-actions :booking="$booking" keep-queue />
                                @else
                                    <a class="text-link" href="{{ route('staff.bookings.show', $booking) }}">View booking</a>
                                @endif
                            </td>
                        </x-staff.row>
                    @endforeach
            </x-staff.table>
        @endif
        <x-booking-pagination :bookings="$bookings" />
    </x-staff.card>
@endsection

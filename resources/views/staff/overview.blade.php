@extends('layouts.staff')

@section('heading', 'Overview')

@section('subtitle', 'See reservations for today, requests awaiting review and blocks in effect.')

@section('page-actions')
    <x-staff.button icon="plus" :href="route('staff.bookings.offline.create')">Record offline reservation</x-staff.button>
@endsection

@section('booking-content')
    <p class="staff-date"><time datetime="{{ $today->toDateString() }}">{{ $today->format('l, F j, Y') }}</time> · Philippine time</p>
    <div class="staff-metrics">
        <x-staff.card as="a" :href="route('staff.bookings.index', ['status' => 'pending'])">
            <span>Pending requests</span><strong>{{ $pendingCount }}</strong><span>Review requests</span>
        </x-staff.card>
        <x-staff.card as="a" :href="route('staff.bookings.index', ['status' => 'confirmed', 'date' => $today->toDateString()])">
            <span>Confirmed today</span><strong>{{ $confirmedCount }}</strong><span>View reservations</span>
        </x-staff.card>
        <x-staff.card as="a" :href="route('staff.blocks.index', ['view' => 'now'])">
            <span>Blocks in effect now</span><strong>{{ $blockCount }}</strong><span>View blocks</span>
        </x-staff.card>
    </div>
    <div class="staff-overview">
        @foreach ([
            ['id' => 'todays-reservations', 'heading' => 'Today’s reservations', 'items' => $reservations, 'empty' => 'No confirmed reservations today.'],
            ['id' => 'awaiting-review', 'heading' => 'Awaiting review', 'items' => $pending, 'empty' => 'No requests are awaiting review.'],
        ] as $panel)
            <x-staff.card aria-labelledby="{{ $panel['id'] }}">
                <h2 id="{{ $panel['id'] }}">{{ $panel['heading'] }}</h2>
                @if ($panel['items']->isNotEmpty())
                <ul class="staff-preview">
                    @foreach ($panel['items'] as $booking)
                        <x-staff.row as="li">
                            <a href="{{ route('staff.bookings.show', $booking) }}">#{{ $booking->id }} · {{ $booking->guest?->name ?? $booking->offline_guest_name }}</a>
                            <span>{{ $booking->space->name }} · {{ $booking->starts_at->setTimezone(\App\Support\BookingWindow::TIMEZONE)->format('M j, g:i A') }}</span>
                        </x-staff.row>
                    @endforeach
                </ul>
                @else
                    <x-staff.empty compact :title="rtrim($panel['empty'], '.')" />
                @endif
            </x-staff.card>
        @endforeach
    </div>
@endsection

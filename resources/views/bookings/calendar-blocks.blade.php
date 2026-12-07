@extends('layouts.staff')

@section('heading', 'Calendar blocks')

@section('subtitle', 'Reserve time for maintenance or private use and review block history.')

@section('page-actions')
    <x-staff.button variant="ghost" :href="route('staff.bookings.index')">Back to bookings</x-staff.button>
@endsection

@section('booking-content')
    @php($zone = \App\Support\BookingWindow::TIMEZONE)
    @php($reasons = \App\Models\CalendarBlock::REASONS)

    @if ($spaces->isNotEmpty())
        <x-staff.card>
            <h2>Block time</h2>
            <form class="booking-form" method="post" action="{{ route('staff.blocks.store') }}" data-staff-action>
                @csrf
                <div class="booking-fields">
                    <x-staff.field for-id="block-space" label="Space" icon="chevron">
                        <select id="block-space" name="bookable_space_id" required>
                            <option value="">Choose a space</option>
                            @foreach ($spaces as $space)
                                <option value="{{ $space->id }}" @selected((string) $space->id === old('bookable_space_id'))>{{ $space->name }}</option>
                            @endforeach
                        </select>
                    </x-staff.field>
                    <x-staff.field for-id="block-reason" label="Reason" icon="chevron">
                        <select id="block-reason" name="reason" required>
                            <option value="">Choose a reason</option>
                            @foreach ($reasons as $key => $reason)
                                <option value="{{ $key }}" @selected($key === old('reason'))>{{ $reason }}</option>
                            @endforeach
                        </select>
                    </x-staff.field>
                </div>
                <x-booking-times prefix="block" />
                <x-staff.field for-id="block-note" label="Staff note (optional)">
                    <textarea id="block-note" name="staff_note" rows="3" maxlength="2000">{{ is_string(old('staff_note')) ? old('staff_note') : '' }}</textarea>
                </x-staff.field>
                <x-staff.button type="submit">Block time</x-staff.button>
            </form>
        </x-staff.card>
    @else
        <x-staff.card><x-staff.empty compact title="No active spaces" icon="spaces"><p>There are no active bookable spaces to block.</p></x-staff.empty></x-staff.card>
    @endif

    <x-staff.card class="staff-queue booking-action">
    <x-staff.tabs aria-label="Calendar block status">
        <a class="text-link" href="{{ route('staff.blocks.index') }}" @if (!$history && !$inEffect) aria-current="page" @endif>Active blocks</a>
        <a class="text-link" href="{{ route('staff.blocks.index', ['view' => 'now']) }}" @if ($inEffect) aria-current="page" @endif>In effect now</a>
        <a class="text-link" href="{{ route('staff.blocks.index', ['view' => 'history']) }}" @if ($history) aria-current="page" @endif>Block history</a>
    </x-staff.tabs>
    <h2 class="page-subheading">{{ $selectedBlock ? 'Calendar block #'.$selectedBlock->id : ($history ? 'Block history' : ($inEffect ? 'Blocks in effect now' : 'Active blocks')) }}</h2>
    @if ($blocks->isNotEmpty())
    <ul class="staff-preview">
        @foreach ($blocks as $block)
            <x-staff.row as="li">
                <h3>#{{ $block->id }} · {{ $block->space->name }} · {{ $reasons[$block->reason] }}</h3>
                <dl class="booking-summary">
                    <dt>Start</dt><dd>{{ $block->starts_at->setTimezone($zone)->format('M j, Y, g:i A') }} (Philippine time)</dd>
                    <dt>End</dt><dd>{{ $block->ends_at->setTimezone($zone)->format('M j, Y, g:i A') }} (Philippine time)</dd>
                    <dt>Created</dt><dd>{{ $block->creator->name }} · {{ $block->created_at->setTimezone($zone)->format('M j, Y, g:i A') }}</dd>
                    @if ($block->released_at)
                        <dt>Released</dt><dd>{{ $block->releaser->name }} · {{ $block->released_at->setTimezone($zone)->format('M j, Y, g:i A') }}</dd>
                    @endif
                    <dt>Status</dt><dd><x-staff.chip :status="$history ? 'inactive' : 'active'">{{ $block->released_at ? 'Released' : ($history ? 'Ended' : 'Active') }}</x-staff.chip></dd>
                    @if ($block->staff_note)
                        <dt>Staff note</dt><dd>{{ $block->staff_note }}</dd>
                    @endif
                </dl>
                @unless ($history)
                    <form method="post" action="{{ route('staff.blocks.release', $block) }}" data-staff-action>
                        @csrf
                        <x-staff.button type="submit" variant="ghost">Release block</x-staff.button>
                    </form>
                @endunless
            </x-staff.row>
        @endforeach
    </ul>
    @else
        <x-staff.empty compact :title="rtrim($history ? 'No past or released blocks.' : ($inEffect ? 'No blocks are in effect right now.' : 'No active calendar blocks.'), '.')" icon="calendar-check" />
    @endif
    <x-booking-pagination :bookings="$blocks" />
    </x-staff.card>
@endsection

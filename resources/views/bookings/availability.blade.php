@extends('layouts.booking')

@section('heading', $eventVenuesOnly ? 'Event venue availability' : 'Resort availability')
@section('intro', $eventVenuesOnly
    ? 'Check available event venues in Philippine time and request a space for your gathering.'
    : 'Check spaces in Philippine time. Confirmed reservations and calendar blocks close their scheduled windows. Pending requests leave spaces open.')

@section('booking-content')
    @if ($hasActiveSpaces)
        <ol class="booking-step" aria-label="Booking steps">
            <li @if (!$checked || $spaces->isEmpty()) aria-current="step" @endif>1. Check availability</li>
            <li @if ($checked && $spaces->isNotEmpty()) aria-current="step" @endif>2. Request a space</li>
        </ol>

        <form class="booking-form card" method="get" action="{{ route('availability') }}">
            @if ($eventVenuesOnly)
                <input type="hidden" name="type" value="event venue">
            @endif
            <x-public.booking-dates prefix="availability" />
            <x-public.button type="submit" :variant="$checked && $spaces->isNotEmpty() && (auth()->guest() || Gate::allows('request-booking')) ? 'secondary' : 'primary'">Check availability</x-public.button>
        </form>
    @endif

    <section class="booking-main" aria-labelledby="listed-spaces">
        @if (!$hasActiveSpaces)
            <x-public.card class="booking-panel">
                <h2 id="listed-spaces">{{ $eventVenuesOnly ? 'Online event venue booking is currently unavailable.' : 'Online booking is currently unavailable.' }}</h2>
                <x-public.button variant="text" :href="route('contact').'#contact-reservations'">Contact the resort</x-public.button>
            </x-public.card>
        @elseif ($spaces->isEmpty())
            <x-public.card class="booking-panel">
                <h2 id="listed-spaces">No spaces are available for the full time you selected.</h2>
                <p>Try a shorter window or a different date.</p>
                <x-public.button variant="text" href="#availability-starts_at">Edit dates and times</x-public.button>
            </x-public.card>
        @else
            <x-public.heading id="listed-spaces" :title="$checked ? 'Spaces available for these dates' : 'Spaces open for requests'" />
            <ul class="booking-list">
                @foreach ($spaces as $space)
                    <x-public.card as="li" class="booking-panel">
                        <h3>{{ $space->name }}</h3>
                        <p>{{ ucfirst($space->type) }} · {{ $space->capacityLabel() }}</p>
                    </x-public.card>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($blockedSpaces->isNotEmpty())
        @php($zone = \App\Support\BookingWindow::TIMEZONE)
        <section class="booking-main" aria-labelledby="unavailable-windows">
            <x-public.heading id="unavailable-windows" title="Unavailable windows" />
            <ul class="booking-list">
                @foreach ($blockedSpaces as $space)
                    <x-public.card as="li" class="booking-panel">
                        <h3>{{ $space->name }} · Unavailable</h3>
                        @foreach ($space->calendarBlocks as $block)
                            <p>{{ $block->starts_at->setTimezone($zone)->format('M j, Y, g:i A') }}
                                to {{ $block->ends_at->setTimezone($zone)->format('M j, Y, g:i A') }} (Philippine time)</p>
                        @endforeach
                    </x-public.card>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($spaces->isNotEmpty())
        @can('request-booking')
            @php($oldKey = old('idempotency_key'))
            <section class="booking-main" aria-labelledby="request-space">
                <x-public.heading id="request-space" title="Request a space" />
                <div class="booking-detail" x-data="bookingPreview">
                    <form x-ref="request" @input="readForm()" @change="readForm()" class="booking-form card" method="post" action="{{ route('booking-requests.store') }}">
                        @csrf
                        <input type="hidden" name="idempotency_key" value="{{ is_string($oldKey) && \Illuminate\Support\Str::isUuid($oldKey) ? $oldKey : $idempotencyKey }}">
                        <div class="booking-fields">
                            <x-public.field id="bookable-space" label="Space" error-key="bookable_space_id">
                                <select id="bookable-space" name="bookable_space_id"
                                        @error('bookable_space_id') aria-invalid="true" aria-describedby="bookable-space-error" @enderror required>
                                    <option value="">Choose a space</option>
                                    @foreach ($spaces as $space)
                                        <option value="{{ $space->id }}" data-space-name="{{ $space->name }}" data-capacity="{{ $space->capacity }}" @selected((string) $space->id === old('bookable_space_id'))>{{ $space->name }} · {{ $space->capacityLabel() }}</option>
                                    @endforeach
                                </select>
                            </x-public.field>
                            <x-public.field id="party-size" label="Party size" error-key="party_size">
                                <input id="party-size" name="party_size" type="number" min="1" :max="capacity" value="{{ is_scalar(old('party_size')) ? old('party_size') : '' }}"
                                       aria-describedby="party-size-limit party-size-capacity-error @error('party_size') party-size-error @enderror"
                                       @error('party_size') aria-invalid="true" @else :aria-invalid="overCapacity ? 'true' : null" @enderror required>
                                <small id="party-size-limit" aria-live="polite" x-text="capacity ? 'Maximum party size: ' + capacity : (space ? 'No fixed guest limit' : 'Choose a space to see its capacity.')">Choose a space to see its capacity.</small>
                                <small class="field-error" id="party-size-capacity-error" x-show="overCapacity" x-cloak>Enter a party size within the limit for this space.</small>
                            </x-public.field>
                        </div>
                        <x-public.booking-dates prefix="request" />
                        <x-public.button type="submit" :variant="$checked ? 'primary' : 'secondary'">Send booking request</x-public.button>
                    </form>
                    <x-public.request-preview />
                </div>
            </section>
        @endcan
        @guest
            <x-public.button :href="route('login')" :variant="$checked ? 'primary' : 'secondary'">Sign in to request a space</x-public.button>
        @endguest
    @endif
@endsection

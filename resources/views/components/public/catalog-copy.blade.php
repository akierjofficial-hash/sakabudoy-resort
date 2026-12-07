@props(['listing', 'today'])

<div class="card-copy">
    @if ($listing->category === 'room')
        <div class="room-summary">
            <h3>{{ $listing->name }}</h3>
            @if ($listing->published && ($listing->regular_rate !== null || $listing->promoActive($today)))
                <p class="listing-rate"><x-public.listing-rate :rate="$listing" :$today :unit="$listing->rate_unit" /></p>
            @endif
        </div>
    @else
        <h3>{{ $listing->name }}</h3>
    @endif
    @if ($listing->category === 'cottage' && $listing->capacity === null)
        <p>No fixed guest limit</p>
    @elseif (in_array($listing->category, ['room', 'cottage'], true) && $listing->capacity !== null)
        <p>{{ $listing->capacityDisplay() }} {{ \Illuminate\Support\Str::plural('guest', $listing->capacity) }}</p>
    @endif
    @if (filled($listing->description))
        <p>{{ $listing->description }}</p>
    @endif
    @if ($listing->category === 'room')
        <x-public.booking-action variant="text">
            Contact &amp; reservations<span class="visually-hidden"> for {{ $listing->name }}</span>
        </x-public.booking-action>
    @else
        <p class="listing-rate"><x-public.listing-rate :rate="$listing" :$today :unit="$listing->rate_unit" /></p>
    @endif
</div>

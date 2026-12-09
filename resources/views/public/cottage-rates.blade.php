@php
    $sharedLimit = $rates->isNotEmpty() && $rates->every(fn ($cottage) => $cottage->capacity === null);
@endphp

<section class="facilities-catalog light" data-header-theme="light" aria-labelledby="cottages-heading">
    <div class="shell">
        <header class="facilities-heading">
            <div>
                <p class="facilities-eyebrow">{{ $page['nav'] }}</p>
                <h1 id="cottages-heading">Day-use cottages</h1>
                <p class="facilities-intro">Pick a spot for the day at the resort.</p>
            </div>
            @if ($sharedLimit)
                <p class="facilities-limit"><x-public.icon name="people" /> No fixed guest limit</p>
            @endif
        </header>
        @if ($rates->isNotEmpty())
            <x-public.facility-listings :listings="$rates" :$today :$sharedLimit />
            @messengerBooking
                <x-public.booking-action />
            @endmessengerBooking
        @endif
    </div>
</section>

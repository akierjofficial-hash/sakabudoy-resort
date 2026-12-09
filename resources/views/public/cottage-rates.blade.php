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
        @php($messengerUrl = \App\Support\PublicBooking::messengerUrl())
        <section id="in-house-catering" class="offer-card catering-offer" aria-labelledby="catering-heading">
            <div class="offer-copy">
                <h2 id="catering-heading">In-house catering</h2>
                <p>Free venue with a catering order for at least 50 guests.</p>
                <dl class="catering-rates" aria-label="Catering prices per person">
                    <div><dt>Budget</dt><dd>₱299</dd></div>
                    <div><dt>Standard</dt><dd>₱399</dd></div>
                    <div><dt>Premium</dt><dd>₱499</dd></div>
                </dl>
                <p class="catering-unit">Prices per person</p>
                <x-public.button variant="text" :href="$messengerUrl ?? route('contact').'#contact-reservations'">
                    {{ $messengerUrl ? 'Ask about catering on Messenger' : 'Ask about catering' }}
                </x-public.button>
            </div>
            <x-public.offer-poster :poster="config('resort.catering_promo')" id="catering-poster" />
        </section>
        @if ($rates->isNotEmpty())
            <x-public.facility-listings :listings="$rates" :$today :$sharedLimit />
            @messengerBooking
                <x-public.booking-action />
            @endmessengerBooking
        @endif
    </div>
</section>

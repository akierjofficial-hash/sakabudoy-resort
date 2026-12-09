@extends('layouts.resort')

@php
    $title = match ($slug) {
        'about' => 'About us',
        'accommodations' => 'Overnight rooms',
        'facilities' => 'Resort facilities',
        'contact' => 'Contact & reservations',
        default => $page['title'],
    };
@endphp

@section('title', $title.' | '.config('resort.name'))
@section('description', $page['intro'])

@section('content')
    @if ($slug === 'facilities')
        @include('public.cottage-rates')
    @else
        <x-public.page-banner :title="$title" :intro="$slug === 'contact' && \App\Support\PublicBooking::usesMessenger() ? null : $page['intro']" />
    @endif

    <section class="section light" data-header-theme="light" @if ($slug === 'contact') id="contact-reservations" @endif aria-label="{{ $title }} information">
        <div class="shell">
            @switch($slug)
                @case('accommodations')
                    <h2 id="room-photos-heading" class="visually-hidden">Explore the rooms</h2>
                    <div class="cards cards--first room-cards accommodation-list" role="region" aria-labelledby="room-photos-heading">
                        @forelse ($rates as $room)
                            <x-public.catalog-card :listing="$room" :$today />
                        @empty
                            <p>No room listings are currently published.</p>
                        @endforelse
                    </div>
                    @break

                @case('contact')
                    <x-public.heading title="Plan your stay" />
                    <div class="contact-layout">
                        <x-public.card class="contact-card" icon="pin">
                            <h3>Visit us</h3>
                            <address>{{ config('resort.address') }}</address>
                            @messengerBooking
                                <p>Message us with your preferred dates, number of guests, and the room, cottage, or venue you’re interested in. Our team will check availability and confirm your reservation.</p>
                            @endmessengerBooking
                            <x-public.booking-action :href="route('availability')">Browse availability</x-public.booking-action>
                            <dl class="resort-contact-details">
                                <div>
                                    <dt>Phone</dt>
                                    <dd><a href="tel:{{ config('resort.contact.phone_international') }}">{{ config('resort.contact.phone') }}</a></dd>
                                </div>
                                <div>
                                    <dt>Email</dt>
                                    <dd><a href="mailto:{{ config('resort.contact.email') }}">{{ config('resort.contact.email') }}</a></dd>
                                </div>
                                <div>
                                    <dt>Instagram</dt>
                                    <dd><a href="https://www.instagram.com/{{ config('resort.contact.instagram') }}/">{{ '@'.config('resort.contact.instagram') }}</a></dd>
                                </div>
                            </dl>
                            <x-resort-directions />
                        </x-public.card>
                        <div class="contact-reception">
                            <h3>Where to check in</h3>
                            <x-public.mosaic :items="config('resort.reception_photos')" variant="even" />
                        </div>
                    </div>
                    @break

                @case('about')
                    @include('public.about')
                    @break

                @case('facilities')
                    <h2 class="visually-hidden">{{ $title }}</h2>
                    <div class="cards cards--first">
                        @foreach (config('resort.highlights') as $highlight)
                            @if ($highlight['route'] !== 'accommodations')
                                <x-resort-highlight variant="card" :highlight="$highlight" :photo="$highlight['route'] === 'restaurant' ? config('resort.dining_photos.0') : null" :link="$highlight['route'] !== $slug || isset($highlight['anchor'])" />
                            @endif
                        @endforeach
                    </div>
                    @break

                @case('restaurant')
                    <div class="mosaic-lead">
                        <x-public.heading title="Covered dining with a view" intro="Dine-in and takeout available." />
                    </div>
                    <x-public.mosaic :items="config('resort.dining_photos')" />
                    <section class="dining-menu" aria-labelledby="dining-menu-heading">
                        <x-public.heading id="dining-menu-heading" title="Restaurant Menu" intro="Select a menu to enlarge it." />
                        <x-resort-gallery :photos="config('resort.dining_menu')" label-id="dining-menu-caption" full-size-link class="dining-menu-gallery" />
                    </section>
                    @break

            @endswitch
        </div>
    </section>

    @if ($slug === 'facilities')
        <section class="section light" data-header-theme="light" aria-label="Cottages and admission">
            <div class="shell">
                <section class="admission-panel" aria-labelledby="admission-heading">
                    <header class="admission-header">
                        <div>
                            <h2 id="admission-heading">Entrance &amp; pool rates</h2>
                            <p>Per person, in Philippine pesos</p>
                        </div>
                        <x-public.icon name="pool" />
                    </header>
                    <table aria-labelledby="admission-heading">
                        <thead><tr><th scope="col">Admission</th><th scope="col">Adult</th><th scope="col">Child</th></tr></thead>
                        <tbody>
                            @foreach ($admissionRates as $rate)
                                <tr>
                                    <th scope="row">{{ $rate->label }}</th>
                                    <td>₱{{ number_format($rate->adult, 2) }}</td>
                                    <td>₱{{ number_format($rate->child, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <dl class="admission-inclusions">
                        <div><dt>Diners</dt><dd>Free resort entrance</dd></div>
                        <div><dt>Room guests</dt><dd>Pool access included</dd></div>
                    </dl>
                </section>
            </div>
        </section>
        <section id="host-an-event" class="section section--compact light" data-header-theme="light" aria-labelledby="event-heading">
            <div class="shell">
                <div class="split">
                    <x-public.photo path="images/Scenery/Eppie Hall for Events.jpeg"
                        preview="images/previews/event-setup" preview-sizes="(min-width: 900px) 45vw, 100vw"
                        alt="Tables and chairs arranged for a gathering in the function hall" />
                    <div class="section-copy">
                        <x-public.heading id="event-heading" title="Host an event" />
                        <p>Request a venue for your gathering. Catering is available for groups of at least 50 people.</p>
                        @if (\App\Support\PublicBooking::usesMessenger())
                            <x-public.button :href="config('resort.messenger_url')">Ask about an event</x-public.button>
                        @elseif ($hasBookableEventVenue)
                            <x-public.button :href="route('availability', ['type' => 'event venue'])">Check venue availability</x-public.button>
                        @else
                            <x-public.button :href="route('contact').'#contact-reservations'">Ask about an event</x-public.button>
                        @endif
                    </div>
                </div>
                @php($venueCards = $eventRates->filter(fn ($listing) => !empty($listing->photos) || filled($listing->description)))
                @if ($eventRates->isNotEmpty())
                    <x-public.facility-listings :listings="$venueCards->concat($eventRates->diff($venueCards))" :$today label="Event rates" />
                @endif
                @php($messengerUrl = \App\Support\PublicBooking::messengerUrl())
                <section class="offer-card catering-offer" aria-labelledby="catering-heading">
                    <x-public.offer-poster :poster="config('resort.catering_promo')" id="catering-poster" />
                    <div class="offer-copy">
                        <h3 id="catering-heading">In-house catering</h3>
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
                </section>
            </div>
        </section>
    @endif
@endsection

@extends('layouts.resort')

@section('description', 'Swim overlooking Tañon Strait, stay overnight, or dine at SakaBudoy Mountain Resort in Guihulngan City. Book via Messenger.')

@push('preloads')
    <link rel="preload" as="image" href="{{ asset('images/pool-tanon-strait.jpg') }}" fetchpriority="high">
@endpush

@section('content')
    <section class="hero dark" data-header-theme="dark" aria-labelledby="resort-heading">
        <img class="hero-photo" src="{{ asset('images/pool-tanon-strait.jpg') }}" width="2048" height="1536"
             alt="" fetchpriority="high" decoding="async">
        <div class="shell hero-inner">
            <div class="hero-copy">
                <p class="hero-location">{{ config('resort.hero_location') }}</p>
                <h1 id="resort-heading">SakaBudoy <em>Mountain Resort</em></h1>
                <p class="tagline">Relax. Refresh. Reconnect with nature.</p>
                <address class="hero-address"><x-public.icon name="pin" /> {{ config('resort.address') }}</address>
                <x-public.booking-action :href="route('contact').'#contact-reservations'">Book your stay</x-public.booking-action>
            </div>
        </div>
        <span class="hero-scroll-cue" aria-hidden="true"></span>
    </section>

    <section class="section light highlights" data-header-theme="light" aria-labelledby="highlights-heading">
        <div class="shell">
            <x-public.heading id="highlights-heading" title="Explore the resort" />
            @php
                $highlights = collect(config('resort.highlights'));
                $featuredKey = $highlights->search(fn ($item) => $item['featured'] ?? false);
                $lead = $highlights->pull($featuredKey === false ? $highlights->keys()->first() : $featuredKey);
            @endphp
            @if ($lead)
                <div class="highlight-grid">
                    <x-resort-highlight :highlight="$lead" variant="lead" />
                    <div class="highlight-rows">
                        @foreach ($highlights as $highlight)
                            <x-resort-highlight :highlight="$highlight" />
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

    <section id="resort-grounds" class="section dark" data-header-theme="dark" aria-labelledby="about-heading">
        <div class="shell split">
            <div class="photo-collage">
                @foreach (config('resort.home_scenery') as $photo)
                    <figure>
                        <x-public.photo :path="$photo['path']" :preview="$photo['preview']" :alt="$photo['alt']"
                            :preview-sizes="$loop->first ? '(min-width: 737px) 45vw, 100vw' : '(min-width: 737px) 23vw, 50vw'" />
                        <figcaption>{{ $photo['caption'] }}</figcaption>
                    </figure>
                @endforeach
            </div>
            <div class="section-copy">
                <x-public.heading id="about-heading" eyebrow="About us" title="A dream that grew" accent="with love and blessings" intro="Set in Sitio Bato, Barangay Malusay, SakaBudoy looks out across Tañon Strait. Come for a swim, stay overnight, or spend the day together." />
                <div class="actions">
                    <x-public.button variant="text" :href="route('about')">Read our story</x-public.button>
                </div>
            </div>
        </div>
    </section>

    <section class="section paper experiences" data-header-theme="light" aria-labelledby="experiences-heading">
        <div class="shell">
            <x-public.heading id="experiences-heading" title="Stay, dine and gather" />
            <div class="experience-grid">
                @foreach (config('resort.experiences') as $experience)
                    <article class="experience experience--{{ $experience['route'] }}">
                        <figure class="experience-photo">
                            <x-public.photo :path="$experience['photo']" :alt="$experience['alt']"
                                :preview="$experience['preview'] ?? null"
                                preview-sizes="(max-width: 736px) 107vw, (max-width: 120rem) 67vw, 1200px" />
                            @isset($experience['photo_caption'])
                                <figcaption>{{ $experience['photo_caption'] }}</figcaption>
                            @endisset
                        </figure>
                        <p class="experience-label">{{ $experience['label'] ?? config('resort.pages.'.$experience['route'].'.nav') }}</p>
                        <h3>{{ $experience['title'] }}</h3>
                        <p class="experience-description">{{ $experience['description'] }}</p>
                        <x-public.button class="experience-link" variant="text" :href="route($experience['route']).($experience['anchor'] ?? '')">{{ ucfirst(strtolower($experience['link'])) }}</x-public.button>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    @php($messengerUrl = \App\Support\PublicBooking::messengerUrl())
    <section class="section dark christmas-offers" data-header-theme="dark" aria-labelledby="christmas-offers-heading">
        <div class="shell">
            <x-public.heading id="christmas-offers-heading" title="Christmas Packages"
                intro="Ask the resort team about available dates." />
            <div class="christmas-offer-grid">
                @foreach (config('resort.christmas_packages') as $offer)
                    <article class="offer-card">
                        <x-public.offer-poster :poster="$offer" :id="'christmas-poster-'.$loop->iteration" />
                        <div class="offer-copy">
                            <h3>{{ $offer['caption'] }}</h3>
                            <p class="offer-rate"><strong>{{ $offer['price'] }}</strong><span>{{ $offer['guests'] }}</span></p>
                            <p>{{ $offer['description'] }}</p>
                            <x-public.button variant="text" :href="$messengerUrl ?? route('contact').'#contact-reservations'">
                                {{ $messengerUrl ? 'Ask on Messenger' : 'Contact the resort' }}<span class="visually-hidden"> about the {{ $offer['caption'] }}</span>
                            </x-public.button>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <x-public.visit-band />
@endsection

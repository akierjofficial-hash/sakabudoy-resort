@php
    $covers = $rates->map(fn ($rate) => $rate->photos[0] ?? null)->filter();
    $cover = $covers->first();
    $showThumbnails = $covers->pluck('path')->unique()->count() > 1;
    $messengerUrl = \App\Support\PublicBooking::messengerUrl();
    $inquiryLabel = $messengerUrl ? 'Ask on Messenger for price and availability' : 'Contact us for price and availability';
@endphp
<section @class(['cottage-layout', 'has-photo' => $cover]) aria-labelledby="cottages-heading">
    @if ($cover)
        <x-public.photo class="cottage-cover" :path="$cover['path']" :alt="$cover['alt']" :preview="$cover['preview'] ?? null" />
    @endif
    <div>
        <x-public.heading :eyebrow="$page['nav']" id="cottages-heading" title="Day-use cottages" />
        <ul class="rate-list">
            @foreach ($rates as $cottage)
                <li>
                    @if ($showThumbnails && $cottage->photos)
                        <x-resort-gallery :photos="$cottage->photos" :label-id="'cottage-'.$cottage->key" cover-only class="rate-thumb" />
                    @endif
                    <div class="rate-details">
                        <h3>{{ $cottage->name }}</h3>
                        <p>{{ $cottage->description ?: ($cottage->capacity === null ? 'No fixed guest limit' : $cottage->capacityDisplay().' '.\Illuminate\Support\Str::plural('guest', $cottage->capacity)) }}</p>
                        @if ($cottage->price_on_request)
                            <x-public.button class="cottage-inquiry" variant="text"
                                :href="$messengerUrl ?? route('contact').'#contact-reservations'"
                                :aria-label="$inquiryLabel.' for '.$cottage->name">
                                {{ $inquiryLabel }}
                            </x-public.button>
                        @endif
                    </div>
                    @if (!$cottage->price_on_request && $cottage->published && ($cottage->regular_rate !== null || $cottage->promoActive($today)))
                        <span class="rate-leader" aria-hidden="true"></span>
                        <span class="cottage-price"><x-public.listing-rate :rate="$cottage" :$today :unit="$cottage->rate_unit" /></span>
                    @endif
                </li>
            @endforeach
        </ul>
        @messengerBooking
            <x-public.booking-action />
        @endmessengerBooking
    </div>
</section>

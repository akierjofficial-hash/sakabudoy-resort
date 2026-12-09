@props(['listings', 'today', 'sharedLimit' => false, 'label' => null])

@php
    $messengerUrl = \App\Support\PublicBooking::messengerUrl();
    $inquiryLabel = $messengerUrl ? 'Ask on Messenger for price and availability' : 'Contact us for price and availability';
@endphp

<ul class="facility-listings" @if ($label) aria-label="{{ $label }}" @endif>
    @foreach ($listings as $listing)
        @php
            $isCottage = $listing->category === 'cottage';
            $showPrice = !$listing->price_on_request && (!$isCottage || ($listing->published && ($listing->regular_rate !== null || $listing->promoActive($today))));
            $photos = array_values(array_filter($listing->photos ?? [], fn ($photo) =>
                !isset($photo['file']) || \Illuminate\Support\Facades\Storage::disk('local')->exists($photo['file'])
            ));
        @endphp
        <li class="facility-listing">
            @if ($photos)
                <x-resort-gallery :$photos :label-id="'facility-photo-'.$listing->key" cover-only facility-cover :eager="$loop->index < 2" class="facility-gallery" />
            @else
                <div class="facility-photo" aria-hidden="true"></div>
            @endif
            <div class="facility-summary">
                @if ($isCottage)
                    <h2 class="facility-name">{{ $listing->name }}</h2>
                @else
                    <h3 class="facility-name">{{ $listing->name }}</h3>
                @endif
                @if ($showPrice)
                    <span class="facility-leader" aria-hidden="true"></span>
                    <span class="facility-price"><x-public.listing-rate :rate="$listing" :$today :unit="$listing->rate_unit" /></span>
                @endif
            </div>
            @if ($isCottage && !$sharedLimit)
                <p class="facility-detail">{{ $listing->capacity === null ? 'No fixed guest limit' : $listing->capacityDisplay().' '.\Illuminate\Support\Str::plural('guest', $listing->capacity) }}</p>
            @endif
            @if (filled($listing->description))
                <p class="facility-detail">{{ $listing->description }}</p>
            @endif
            @if ($listing->price_on_request)
                <x-public.button class="facility-inquiry" variant="text"
                    :href="$messengerUrl ?? route('contact').'#contact-reservations'"
                    :aria-label="$inquiryLabel.' for '.$listing->name">
                    {{ $inquiryLabel }}
                </x-public.button>
            @endif
        </li>
    @endforeach
</ul>

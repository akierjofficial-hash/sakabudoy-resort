@props(['rate', 'today', 'unit' => null, 'label' => false])

@php
    $promo = $rate?->promoActive($today);
    $amount = $rate?->published ? ($promo ? $rate->promo_rate : $rate->regular_rate) : null;
@endphp

@if ($amount !== null)
    @if ($promo)
        Promo rate
    @elseif ($label && !$unit)
        Rate
    @endif
    <strong>₱{{ number_format((float) $amount, str_ends_with($amount, '.00') ? 0 : 2) }}</strong>
    {{ $unit }}
@else
    <a href="{{ route('contact').'#contact-reservations' }}">Contact us for the rate</a>
@endif

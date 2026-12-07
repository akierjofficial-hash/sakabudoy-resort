@props(['href' => null, 'variant' => 'primary'])

<x-public.button :variant="$variant" :href="\App\Support\PublicBooking::usesMessenger() ? config('resort.messenger_url') : ($href ?? route('contact').'#contact-reservations')" {{ $attributes }}>
    @messengerBooking
        Book via Messenger
    @else
        {{ $slot }}
    @endmessengerBooking
</x-public.button>

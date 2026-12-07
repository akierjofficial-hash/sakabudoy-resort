@props(['inset' => false])

<section @class(['section section--compact dark', 'visit-band--inset' => $inset]) data-header-theme="dark" aria-labelledby="visit-heading">
        <div @class(['split', 'shell' => !$inset])>
            <div class="section-copy">
                <x-public.heading id="visit-heading" title="Contact & reservations" />
                <address>{{ config('resort.address') }}</address>
            </div>
            <div class="actions">
                <x-public.booking-action :href="route('contact').'#contact-reservations'">Reservation details</x-public.booking-action>
                @if ($inset && \App\Support\PublicBooking::usesMessenger())
                    <x-public.button variant="text" :href="route('contact').'#contact-reservations'">Contact details</x-public.button>
                @endif
                <x-resort-directions />
            </div>
        </div>
    </section>

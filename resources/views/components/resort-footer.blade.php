<footer class="site-footer dark" data-header-theme="dark">
    <div class="shell footer-grid">
        <div>
            <x-public.wordmark />
            <p>{{ config('resort.tagline') }}</p>
        </div>
        <nav aria-label="Explore">
            <h2>Explore</h2>
            <a href="{{ route('about') }}">About us</a>
            <a href="{{ route('facilities') }}">Facilities</a>
        </nav>
        <div>
            <h2>Visit us</h2>
            <address>{{ config('resort.address') }}</address>
            <x-resort-directions />
        </div>
        <nav aria-label="Reservations">
            <h2>Reservations</h2>
            <a href="{{ route('contact') }}#contact-reservations">Contact &amp; reservations</a>
            @messengerBooking
                <a href="{{ config('resort.messenger_url') }}">Book via Messenger</a>
            @else
                <a href="{{ route('availability') }}">Availability</a>
            @endmessengerBooking
            @auth
                <x-public.account-links />
            @endauth
        </nav>
    </div>
    <div class="shell footer-bottom">
        <p>&copy; {{ now()->year }} {{ config('resort.name') }}</p>
        @guest
            <a href="{{ route('login') }}">Sign in</a>
        @endguest
    </div>
</footer>

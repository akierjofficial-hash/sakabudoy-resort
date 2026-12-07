<footer class="site-footer dark" data-header-theme="dark">
    <svg class="footer-arch" viewBox="0 0 420 520" fill="none" stroke="currentColor" aria-hidden="true" focusable="false">
        <path d="M30 520V200a180 180 0 0 1 360 0v320M55 520V200a155 155 0 0 1 310 0v320M80 520V200a130 130 0 0 1 260 0v320" />
    </svg>
    <div class="shell footer-grid">
        <div class="footer-brand">
            <x-public.wordmark />
            <p class="footer-tagline">{{ config('resort.tagline') }}</p>
            <p class="footer-location">{{ config('resort.hero_location') }}</p>
        </div>
        <nav aria-label="Explore">
            <h2>Explore</h2>
            <div class="footer-links">
                <a href="{{ route('home') }}">Home</a>
                @foreach (config('resort.pages') as $route => $item)
                    <a href="{{ route($route) }}">{{ $item['nav'] }}</a>
                @endforeach
            </div>
        </nav>
        <div class="footer-visit">
            <h2>Visit us</h2>
            <address><x-public.icon name="pin" />{{ config('resort.address') }}</address>
            <x-resort-directions />
        </div>
        <nav aria-label="Reservations">
            <h2>Reservations</h2>
            <div class="footer-links">
            <a href="{{ route('contact') }}#contact-reservations">Contact &amp; reservations</a>
            @messengerBooking
                <a href="{{ config('resort.messenger_url') }}">Book via Messenger</a>
            @else
                <a href="{{ route('availability') }}">Availability</a>
            @endmessengerBooking
            @auth
                <x-public.account-links />
            @endauth
            </div>
        </nav>
    </div>
    <div class="shell">
        <div class="footer-bottom">
            <p>&copy; {{ now()->year }} {{ config('resort.name') }}</p>
            <div class="footer-bottom-actions">
                @guest
                    <a href="{{ route('login') }}">Sign in</a>
                @endguest
                <a href="#top" class="footer-top" aria-label="Back to top"><x-public.icon name="arrow" /></a>
            </div>
        </div>
    </div>
</footer>

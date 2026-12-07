@props(['overHero' => false])

<header @class(['site-header', 'site-header--over-hero' => $overHero])
        x-data="publicNavigation"
        @scroll.window.passive="updateTheme()" @resize.window="updateTheme()"
        @keydown.escape="if (open) close()"
        @keydown.tab="keepFocus($event)"
        :class="{ 'is-open': open, 'is-scrolled': scrolled }"
        :data-theme="open ? 'dark' : theme">
    <div class="shell header-inner">
        <x-public.wordmark />
        <button class="menu-toggle" type="button" x-cloak x-ref="toggle" @click="open ? close() : show()"
                aria-controls="main-navigation" :aria-expanded="String(open)"
                :aria-label="open ? 'Close menu' : 'Open menu'">
            <span x-show="!open"><x-public.icon name="menu" /></span>
            <span x-show="open"><x-public.icon name="close" /></span>
        </button>
        <nav id="main-navigation" class="main-navigation" aria-label="Main navigation" x-ref="navigation"
            :class="open ? 'is-open' : 'is-closed'" @click="if (open && $event.target.closest('a')) close(false)" @submit="if (open) close(false)">
            <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Home <x-public.icon name="chevron-right" /></a>
            @foreach (config('resort.pages') as $route => $item)
                <a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $item['nav'] }} <x-public.icon name="chevron-right" /></a>
            @endforeach
            <div class="mobile-nav-actions">
                @guest
                    <a class="mobile-account-pill" href="{{ route('login') }}"><x-public.icon name="user" /> Sign in</a>
                @else
                    <div class="mobile-account-card">
                        <span class="mobile-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                        <div><strong>{{ auth()->user()->name }}</strong><small>Signed in</small></div>
                    </div>
                    <div class="mobile-account-actions"><x-public.account-links /></div>
                @endguest
                <x-public.booking-action :href="route('contact').'#contact-reservations'" @click="close(false)">Book your stay</x-public.booking-action>
                <p class="mobile-address">{{ config('resort.address') }}</p>
            </div>
        </nav>
        <div class="header-actions">
            <div class="account">
                @guest
                    <a class="nav-account" href="{{ route('login') }}" @if(request()->routeIs('login')) aria-current="page" @endif>Sign in</a>
                @else
                    <details @keydown.escape.stop="$el.open = false; $el.querySelector('summary').focus()" @click.outside="$el.open = false">
                        <summary class="nav-account"><x-public.icon name="user" /><span title="{{ auth()->user()->name }}">{{ auth()->user()->name }}</span></summary>
                        <div class="account-links"><x-public.account-links /></div>
                    </details>
                @endguest
            </div>
            <x-public.booking-action class="header-book" :href="route('contact').'#contact-reservations'">Book your stay</x-public.booking-action>
        </div>
    </div>
</header>

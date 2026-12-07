@extends('layouts.resort')

@section('title', 'Sign in | '.config('resort.name'))

@section('content')
    @php($staffSignIn = config('app.env') === 'local')
    <x-public.page-banner heading-id="sign-in-heading" title="Sign in" :intro="\App\Support\PublicBooking::usesMessenger() ? 'Guests can sign in to check existing requests. Resort staff sign in here to manage bookings.' : 'Guests can sign in to request a reservation or check its status. Resort staff sign in here to manage bookings.'" />
    <section class="section sign-in-page light" data-header-theme="light" aria-labelledby="sign-in-heading">
        <div class="shell sign-in-layout">
            @if (config('resort.hero_photo'))
                <figure class="sign-in-photo">
                    <x-public.photo :path="config('resort.hero_photo')" alt="The SakaBudoy pool and footbridge overlooking Tañon Strait" shape="arch" />
                    <figcaption class="hero-badge">
                        <span class="hero-badge-icon"><x-public.icon name="pin" /></span>
                        <span><strong>Tañon Strait</strong><small>Guihulngan City, Negros Oriental</small></span>
                    </figcaption>
                </figure>
            @endif

            <div class="sign-in-content">
                <x-public.card class="sign-in-card">
                    <x-public.booking-feedback />
                    @if ($staffSignIn)
                        <form class="booking-form staff-login" method="post" action="{{ route('login.staff') }}">
                            @csrf
                            <h2>Staff sign in</h2>
                            <x-public.field id="staff-email" label="Email" error-key="email">
                                <div class="sign-in-input">
                                    <x-public.icon name="mail" />
                                    <input id="staff-email" name="email" type="email" autocomplete="username"
                                           value="{{ is_string(old('email')) ? old('email') : '' }}"
                                           @error('email') aria-invalid="true" aria-describedby="staff-email-error" @enderror required>
                                </div>
                            </x-public.field>
                            <x-public.field id="staff-password" label="Password" error-key="password">
                                <div class="sign-in-input sign-in-input--password" x-data="{ visible: false }">
                                    <x-public.icon name="lock" />
                                    <input id="staff-password" name="password" type="password" :type="visible ? 'text' : 'password'"
                                           autocomplete="current-password"
                                           @error('password') aria-invalid="true" aria-describedby="staff-password-error" @enderror required>
                                    <button class="password-toggle" type="button" @click="visible = !visible" x-cloak
                                            :aria-label="visible ? 'Hide password' : 'Show password'" aria-controls="staff-password">
                                        <span x-show="!visible"><x-public.icon name="eye" /></span>
                                        <span x-show="visible"><x-public.icon name="eye-off" /></span>
                                    </button>
                                </div>
                            </x-public.field>
                            <x-public.button type="submit" class="staff-submit">Sign in</x-public.button>
                        </form>
                        <p class="sign-in-divider">or</p>
                    @endif

                    @if ($googleReady)
                        <x-public.button variant="secondary" class="google-sign-in" :href="route('google.redirect')">
                            <x-public.google-logo /> Continue with Google
                        </x-public.button>
                    @else
                        <x-public.button variant="secondary" class="google-sign-in" disabled aria-describedby="google-unavailable">
                            <x-public.google-logo /> Continue with Google
                        </x-public.button>
                        <p class="google-unavailable" id="google-unavailable">Google sign-in is currently unavailable.</p>
                    @endif
                </x-public.card>
                <p class="sign-in-browse">Just looking? <x-public.booking-action variant="text" :href="route('availability')">Browse availability</x-public.booking-action></p>
            </div>
        </div>
    </section>
@endsection

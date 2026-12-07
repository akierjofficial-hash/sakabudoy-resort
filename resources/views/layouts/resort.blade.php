<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <link rel="icon" href="{{ url('/resort-icon.png') }}" type="image/png" sizes="96x96">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('resort.name'))</title>
    <meta name="description" content="@yield('description', 'Visit SakaBudoy Mountain Resort in Guihulngan City, Negros Oriental.')">
    @stack('preloads')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body id="top" @class(['inner-page' => !request()->routeIs('home')])>
    <a class="skip-link" href="#main">Skip to content</a>
    <x-resort-header :over-hero="request()->routeIs('home')" />
    <main id="main" tabindex="-1">
        @yield('content')
    </main>
    <x-resort-footer />
</body>
</html>

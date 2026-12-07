<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=1" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('heading') | SakaBudoy Staff</title>
    @vite(['resources/css/staff.css', 'resources/js/staff.js'])
</head>
<body class="staff-workspace">
    <a class="staff-skip" href="#staff-main">Skip to content</a>
    <aside class="staff-sidebar">
        <div class="staff-sidebar-content">
            @include('staff.navigation')
        </div>
    </aside>
    <header class="staff-topbar">
        <x-staff.button class="staff-menu-toggle" variant="ghost" icon="menu" data-staff-drawer-open aria-controls="staff-drawer" aria-expanded="false">Menu</x-staff.button>
        <div class="staff-breadcrumb"><span>Resort operations</span><span aria-hidden="true">/</span><span class="staff-current-page" data-staff-breadcrumb>@yield('heading')</span></div>
        <div class="staff-user">
            <span class="staff-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            <span><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }}</small></span>
        </div>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <x-staff.button type="submit" variant="ghost" class="staff-signout">Sign out</x-staff.button>
        </form>
    </header>
    <dialog class="staff-drawer" id="staff-drawer" aria-label="Staff navigation">
        <form method="dialog"><x-staff.button type="submit" variant="ghost" icon="close" autofocus aria-label="Close menu">Close</x-staff.button></form>
        @include('staff.navigation')
    </dialog>
    <main id="staff-main" class="staff-main" data-staff-content tabindex="-1">
        <x-staff.page-header>
            <x-slot:title>@yield('heading')</x-slot:title>
            <x-slot:subtitle>@yield('subtitle')</x-slot:subtitle>
            <x-slot:actions>@yield('page-actions')</x-slot:actions>
        </x-staff.page-header>
        @if (session('status'))
            <p class="staff-feedback" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <ul class="staff-feedback staff-error" role="alert">
                @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        @endif
        @yield('booking-content')
    </main>
    <p class="staff-sr-only" role="status" data-staff-announcement></p>
</body>
</html>

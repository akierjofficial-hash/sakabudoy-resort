@props(['name'])

<svg {{ $attributes->class('staff-icon') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('edit')
            <path d="m14.5 5.5 4 4M4 20l4.6-1 12-12a1.8 1.8 0 0 0 0-2.5l-1.1-1.1a1.8 1.8 0 0 0-2.5 0l-12 12L4 20Z"/>
            @break
        @case('overview')
            <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>
            @break
        @case('bookings')
            <rect x="5" y="3" width="14" height="18" rx="2.5"/><path d="M8.5 8h7m-7 4h7m-7 4h4"/>
            @break
        @case('calendar-check')
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/>
            @if ($name === 'calendar-check')<path d="m8.5 15 2.5 2.5 4.5-4.5"/>@endif
            @break
        @case('spaces')
            <path d="m3 10 9-7 9 7M5 9v11h14V9m-9 11v-6h4v6"/>
            @break
        @case('users')
            <circle cx="9" cy="7" r="3"/><path d="M3 20v-2a5 5 0 0 1 5-5h2a5 5 0 0 1 5 5v2m1-16a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5v2"/>
            @break
        @case('lock')
            <rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14"/>
            @break
        @case('search')
            <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/>
            @break
        @case('chevron')
            <path d="m6 9 6 6 6-6"/>
            @break
        @case('external')
            <path d="M7 17 17 7M7 7h10v10"/>
            @break
        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16"/>
            @break
        @case('close')
            <path d="m6 6 12 12M18 6 6 18"/>
            @break
    @endswitch
</svg>

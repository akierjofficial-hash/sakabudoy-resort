<a class="staff-brand" href="{{ route('staff.overview') }}">
    @if (config('resort.logo'))
        <img src="{{ asset(config('resort.logo')) }}" alt="" width="46" height="46">
    @endif
    <span><strong>SakaBudoy</strong><small>Mountain Resort</small></span>
</a>
<nav class="staff-navigation" aria-label="Staff pages">
    <a href="{{ route('staff.overview') }}" @if(request()->routeIs('staff.overview')) aria-current="page" @endif><x-staff.icon name="overview" />Overview</a>
    <a href="{{ route('staff.bookings.index') }}" @if(request()->routeIs('staff.bookings.*')) aria-current="page" @endif><x-staff.icon name="bookings" />Bookings</a>
    <a href="{{ route('staff.schedule') }}" @if(request()->routeIs('staff.schedule')) aria-current="page" @endif><x-staff.icon name="calendar" />Schedule</a>
    <a href="{{ route('staff.blocks.index') }}" @if(request()->routeIs('staff.blocks.*')) aria-current="page" @endif><x-staff.icon name="calendar-check" />Calendar blocks</a>
    @can('manage-spaces')
        <a href="{{ route('staff.listing-rates.index') }}" @if(request()->routeIs('staff.listing-rates.*')) aria-current="page" @endif><x-staff.icon name="bookings" />Listings &amp; Rates</a>
        <a href="{{ route('staff.spaces.index') }}" @if(request()->routeIs('staff.spaces.*')) aria-current="page" @endif><x-staff.icon name="spaces" />Bookable spaces</a>
    @endcan
    @can('manage-staff')
        <a href="{{ route('staff.access') }}" @if(request()->routeIs('staff.access')) aria-current="page" @endif><x-staff.icon name="users" />Staff access</a>
    @endcan
</nav>
<x-staff.button class="staff-site-link" variant="ghost" :href="route('home')">View resort website <x-staff.icon name="external" /></x-staff.button>

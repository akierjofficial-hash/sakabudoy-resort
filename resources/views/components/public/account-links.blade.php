<a href="{{ route('my-bookings.index') }}">My requests</a>
@can('manage-bookings')
    <a href="{{ route('staff.bookings.index') }}">Staff queue</a>
@endcan
<form method="post" action="{{ route('logout') }}">
    @csrf
    <button class="plain-link" type="submit">Sign out</button>
</form>

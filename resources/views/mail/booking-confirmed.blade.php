<x-mail::message>
# Your booking is confirmed

**Booking reference:** #{{ $bookingReference }}  
**Space:** {{ $spaceName }}  
**Start:** {{ $startsInManila }} (Philippine time)  
**End:** {{ $endsInManila }} (Philippine time)

<x-mail::button :url="route('my-bookings.index')">
My Requests
</x-mail::button>

See you at SakaBudoy Mountain Resort.
</x-mail::message>

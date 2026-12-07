<a href="{{ route('home') }}" class="wordmark" aria-label="{{ config('resort.name') }} home">
    @if (config('resort.logo'))
        <img src="{{ asset(config('resort.logo')) }}" alt="" class="brand-logo" width="44" height="44">
    @endif
    <span><strong>SakaBudoy</strong><small>Mountain Resort</small></span>
</a>

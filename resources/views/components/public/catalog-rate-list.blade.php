@props(['listings', 'today', 'label'])

@if ($listings->isNotEmpty())
    <dl class="listing-rates" aria-label="{{ $label }}">
        @foreach ($listings as $listing)
            <div><dt>{{ $listing->name }}</dt><dd><x-public.listing-rate :rate="$listing" :$today :unit="$listing->rate_unit" /></dd></div>
        @endforeach
    </dl>
@endif

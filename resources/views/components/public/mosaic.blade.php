@props(['items', 'variant' => 'lead', 'rates' => null, 'today' => null])

<div @class(['mosaic', 'mosaic--'.count($items), 'mosaic--even' => $variant === 'even'])>
    @foreach ($items as $item)
        <figure class="mosaic-item">
            <x-public.photo :path="$item['path']" :alt="$item['alt']" :preview="$item['preview'] ?? null"
                :preview-sizes="$loop->first ? '(max-width: 735px) 90vw, 50vw' : '(max-width: 735px) 90vw, 40vw'" />
            @if (filled($item['caption'] ?? null))
                <figcaption>
                    @isset($item['name'])
                        <span class="mosaic-rate">
                            <strong>{{ $item['name'] }}</strong> · <x-public.listing-rate :rate="$rates->get($item['rate_key'])" :$today :unit="$item['rate_unit'] ?? null" />
                        </span>
                    @endisset
                    {{ $item['caption'] }}
                </figcaption>
            @endif
        </figure>
    @endforeach
</div>

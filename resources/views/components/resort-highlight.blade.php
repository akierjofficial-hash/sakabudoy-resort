@props(['highlight', 'link' => true, 'photo' => null, 'variant' => 'row'])

@if ($variant === 'card')
<x-public.card as="article" photo class="facility-highlight">
    <x-public.photo :path="$photo['path'] ?? $highlight['photo']" :alt="$photo['alt'] ?? $highlight['alt'] ?? ''"
        :preview="$photo['preview'] ?? $highlight['preview'] ?? null" preview-sizes="(min-width: 1100px) 25vw, (min-width: 600px) 50vw, 100vw" />
    <div class="card-copy">
        @isset($highlight['photo_caption'])
            <span class="photo-caption">{{ $highlight['photo_caption'] }}</span>
        @endisset
        <h3>
            @if ($link)
                <a href="{{ route($highlight['route']).($highlight['anchor'] ?? '') }}">{{ ucfirst(strtolower($highlight['title'])) }}</a>
            @else
                {{ ucfirst(strtolower($highlight['title'])) }}
            @endif
        </h3>
        <p>{{ $highlight['description'] }}</p>
    </div>
</x-public.card>
@else
    @php($titleId = 'highlight-'.\Illuminate\Support\Str::slug($highlight['title']))
    <a href="{{ route($highlight['route']).($highlight['anchor'] ?? '') }}" class="highlight-{{ $variant }}"
       aria-labelledby="{{ $titleId }}">
        <x-public.photo :path="$highlight['photo']" :alt="$highlight['alt']" :preview="$highlight['preview'] ?? null"
            :class="$highlight['route'] === 'restaurant' ? 'highlight-dining' : ''"
            :preview-sizes="$variant === 'lead' ? '(max-width: 736px) 92vw, 50vw' : '(max-width: 736px) 112px, 200px'" />
        <div class="highlight-copy">
            <h3 id="{{ $titleId }}">{{ ucfirst(strtolower($highlight['title'])) }}<span class="visually-hidden">, view {{ config('resort.pages.'.$highlight['route'].'.nav') }}</span></h3>
            <p>{{ $highlight['description'] }}</p>
        </div>
        <span class="highlight-arrow" aria-hidden="true"><x-public.icon name="arrow" /></span>
    </a>
@endif

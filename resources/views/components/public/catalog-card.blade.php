@props(['listing', 'today'])

<x-public.card as="article" photo class="room-card">
    @if ($listing->photos)
        <x-resort-gallery :photos="$listing->photos" :label-id="'listing-photo-'.$listing->key" thumbnail-strip
            :cover-only="$listing->category === 'room'" class="room-gallery">
            <x-public.catalog-copy :$listing :$today />
        </x-resort-gallery>
    @else
        <x-public.catalog-copy :$listing :$today />
    @endif
</x-public.card>

@props(['photos', 'labelId' => 'gallery-caption', 'thumbnailStrip' => false, 'coverOnly' => false, 'facilityCover' => false, 'eager' => false, 'fullSizeLink' => false])

<div {{ $attributes }} x-data="resortGallery">
    <ul class="gallery-grid">
        @foreach ($photos as $photo)
            <li @if ($facilityCover && !$loop->first) hidden @elseif (($coverOnly && !$loop->first) || ($thumbnailStrip && $loop->index > 3)) x-show="false" @endif>
                <a class="gallery-link" href="{{ asset($photo['path']) }}"
                   @click="show($event, {{ $loop->index }})" data-gallery-photo
                   data-alt="{{ $photo['alt'] }}" data-caption="{{ $photo['caption'] ?? '' }}">
                    @if ($facilityCover)
                        @if ($loop->first)
                            <div class="facility-photo">
                                <img src="{{ asset($photo['path']) }}" alt="{{ $photo['alt'] }}"
                                    loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async">
                            </div>
                        @endif
                    @else
                        <x-public.photo :path="$photo['path']" :alt="$photo['alt']" :preview="$photo['preview'] ?? null" preview-sizes="(max-width: 736px) 90vw, 30vw" />
                    @endif
                    @if (!$facilityCover && $coverOnly && $loop->first)
                        <span class="room-photo-count" x-cloak><x-public.icon name="photos" />{{ count($photos) }} {{ count($photos) === 1 ? 'photo' : 'photos' }}</span>
                    @elseif (!$coverOnly && $thumbnailStrip && $loop->index === 3 && $loop->remaining > 0)
                        <span class="photo-overflow" x-cloak>+{{ $loop->remaining }}<span class="visually-hidden"> more photos</span></span>
                    @endif
                    @if (!$coverOnly && filled($photo['caption']))
                        <span @class(['gallery-caption', 'visually-hidden' => $thumbnailStrip && !$loop->first])>
                            {{ $photo['caption'] }}
                            @if ($fullSizeLink)
                                <span class="gallery-expand"><x-public.icon name="expand" /></span>
                            @endif
                        </span>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
    {{ $slot }}

    <dialog class="gallery-dialog" x-ref="lightbox" aria-label="Photo viewer"
            :aria-labelledby="photo?.dataset.caption ? @js($labelId) : null"
            @close="restoreFocus()" @keydown.right.prevent="move(1)" @keydown.left.prevent="move(-1)">
        <div class="gallery-tools">
            @if (count($photos) > 1)
                <button type="button" @click="move(-1)">Previous</button>
                <button type="button" @click="move(1)">Next</button>
            @endif
            @if ($fullSizeLink)
                <a class="gallery-original" :href="photo?.href" target="_blank" rel="noopener">Open full image <span class="visually-hidden">in a new tab</span></a>
            @endif
            <form method="dialog">
                <button type="submit" autofocus>Close</button>
            </form>
        </div>
        <figure>
            <img :src="photo?.href" :alt="photo?.dataset.alt ?? ''">
            <figcaption id="{{ $labelId }}" aria-live="polite" x-text="photo?.dataset.caption"></figcaption>
        </figure>
    </dialog>
</div>

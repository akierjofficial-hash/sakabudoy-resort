<div class="about-blocks">
    <div class="about-story">
        <x-public.photo path="images/pool-bridge.jpg" alt="The footbridge and pools at SakaBudoy" class="photo-arch" />
        <div class="about-story-copy">
            <x-public.heading eyebrow="Our story" title="A dream that grew" accent="with love and blessings" />
            {{-- The owner's introduction and story paragraphs belong in resort.about. --}}
            @if (filled(config('resort.about.lead')))
                <p class="story-lead">{{ config('resort.about.lead') }}</p>
            @endif
            @foreach (array_filter(config('resort.about.story')) as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
            <h3>At a glance</h3>
            <dl class="about-facts">
                @foreach (array_filter([
                    'Address' => config('resort.address'),
                    'View' => config('resort.about.view'),
                    'Stay types' => implode(' · ', array_filter([config('resort.pages.accommodations.title'), 'Day-use cottages'])),
                    'Function hall' => config('resort.about.catering'),
                ]) as $label => $value)
                    <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
        </div>
    </div>
    <section>
        <x-public.heading title="Everything in one place" />
        <div class="about-tiles">
            @foreach (config('resort.highlights') as $item)
                <a href="{{ route($item['route']).($item['anchor'] ?? '') }}">
                    <h3>{{ $item['title'] }}</h3><p>{{ $item['description'] }}</p>
                </a>
            @endforeach
        </div>
    </section>
    <div class="about-strip">
        @foreach ([
            config('resort.dining_photos.0') + ['caption' => config('resort.experiences.1.photo_caption')],
            ['path' => 'images/Rooms/web/TriangleRoom.webp', 'caption' => 'Triangle room type · Exterior', 'alt' => 'An A-frame cabin with steps in the garden'],
            config('resort.dining_photos.1'),
        ] as $photo)
            <figure>
                <x-public.photo :path="$photo['path']" :alt="$photo['alt']" :preview="$photo['preview'] ?? null" />
                <figcaption>{{ $photo['caption'] }}</figcaption>
            </figure>
        @endforeach
    </div>
    <x-public.visit-band inset />
</div>

@props(['path', 'alt', 'shape' => 'plain', 'eager' => false, 'preview' => null, 'previewSizes' => '100vw'])

@php
    // Dimensions for the resort's original files.
    $sizes = [
        'Room2.webp' => [1440, 810],
        'pool-tanon-strait.jpg' => [2048, 1536],
        'pool-bridge.jpg' => [2048, 1536],
        'garden-seating.jpg' => [1536, 2048],
        'garden-swing.jpg' => [1536, 2048],
        'resort-garden.jpg' => [1423, 640],
        '132087d6-3eed-4a25-bb4e-2b88fefd8b1b.jpg' => [720, 960],
        '4a8860f2-a4e4-4492-9892-6f05ca36abb2.jpg' => [675, 1200],
        '4af932c6-8e7a-458f-a15d-1424f92c61f6.jpg' => [1152, 2048],
        'bcd0f4a2-124e-43ef-ba27-876dfd8f78ae.jpg' => [1080, 810],
        'UmbrellaCottage1.jpeg' => [4536, 8064],
        'Dining2.jpeg' => [5712, 3213],
        'Dining3.jpeg' => [5712, 3213],
        'Delicacies.jpeg' => [5712, 3213],
        'Reception.jpeg' => [5712, 3213],
        'ReceptionHD.jpeg' => [8064, 4536],
        'Scenery (3).jpeg' => [5712, 3213],
        'SceneryMainZoomed.jpeg' => [5712, 3213],
        'Eppie Hall for Events.jpeg' => [7152, 4023],
        'BudoyHall.jpeg' => [5712, 3213],
    ];
    $size = $sizes[basename($path)] ?? null;
@endphp
<div {{ $attributes->class(['frame', 'frame--'.$shape]) }}>
    <img src="{{ asset($preview ? $preview.'-960.webp' : $path) }}" alt="{{ $alt }}"
        @if ($preview) srcset="{{ asset($preview.'-480.webp') }} 480w, {{ asset($preview.'-960.webp') }} 960w" sizes="{{ $previewSizes }}" @endif
        @if ($size) width="{{ $size[0] }}" height="{{ $size[1] }}" @endif
        @if ($eager) fetchpriority="high" @else loading="lazy" decoding="async" @endif>
</div>

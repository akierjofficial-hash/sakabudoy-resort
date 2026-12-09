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
        'beverages.jpg' => [1024, 1536],
        '945605152_1511189680949308_6309057877416140185_n.jpg' => [1199, 1312],
        '945636683_1012421671940580_8475577195425520507_n.jpg' => [1199, 1312],
        '950698040_1175973398251103_2140907047229428987_n.jpg' => [1199, 1312],
        '945605158_1156558143627983_955042313692085393_n.jpg' => [1087, 1446],
        '945684710_1482841363954419_192972064984919416_n.jpg' => [1024, 1536],
        '946718364_30045290848396715_2558608439542998039_n.jpg' => [1024, 1536],
        '946718394_1011926368179493_2436720688833143706_n.jpg' => [1086, 1448],
        '948825996_985190947725446_1684439762058464719_n.jpg' => [1199, 1312],
        '952515906_4561866910745809_7712281254712081936_n.jpg' => [1254, 1254],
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

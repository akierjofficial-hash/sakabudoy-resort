<?php

$strait = 'Tañon Strait';
$catering = 'Catering is available for groups of at least 50 people.';

return [
    'staff_password_login' => (bool) env('STAFF_PASSWORD_LOGIN', false),
    'public_booking_mode' => env('PUBLIC_BOOKING_MODE', 'website'),
    'messenger_url' => env('RESORT_MESSENGER_URL'),
    'name' => 'SakaBudoy Mountain Resort',
    'tagline' => 'Relax. Refresh. Reconnect with Nature.',
    'hero_location' => 'Overlooking Tañon Strait',
    'address' => 'Sitio Bato, Barangay Malusay, Guihulngan City, Negros Oriental 6214, Philippines',
    'contact' => [
        'phone' => '0955 229 5741',
        'phone_international' => '+639552295741',
        'email' => 'sakabudoymountainresort@gmail.com',
        'instagram' => 'sakabudoy',
    ],

    'logo' => 'images/sakabudoy-logo.jpg',
    'hero_photo' => 'images/pool-tanon-strait.jpg',

    'about' => [
        'lead' => null,
        'view' => $strait,
        'catering' => $catering,
        'story' => [],
    ],

    'home_scenery' => [
        ['path' => 'images/4af932c6-8e7a-458f-a15d-1424f92c61f6.jpg', 'preview' => 'images/previews/resort-aerial', 'caption' => 'Aerial view of the resort', 'alt' => 'Aerial view of the blue resort pools, garden paths, and I Love Budoy sign'],
        ['path' => 'images/Scenery/Scenery (3).jpeg', 'preview' => 'images/previews/garden-path', 'caption' => 'Garden path', 'alt' => 'A path through the garden bordered by palms, low stone walls, and flags'],
        ['path' => 'images/Scenery/SceneryMainZoomed.jpeg', 'preview' => 'images/previews/budoy-sign', 'caption' => 'I ♥ BUDOY sign', 'alt' => 'The colorful I Love Budoy sign on a grassy slope beneath palm trees'],
    ],

    'dining_photos' => [
        ['path' => 'images/Dining/Dining2.jpeg', 'preview' => 'images/previews/covered-dining', 'alt' => 'Red-covered tables beneath a roof hung with lanterns, overlooking the hillside and sea'],
        ['path' => 'images/Dining/Dining3.jpeg', 'alt' => 'Woven chairs and dark tables on an open-sided patio beside the resort lawn', 'caption' => 'Outdoor seating'],
        ['path' => 'images/Delicacies/Delicacies.jpeg', 'alt' => 'A tray with a sizzling plate, rice, fries, and two drinks on a red tablecloth', 'caption' => 'A glimpse of the food'],
    ],

    'dining_menu' => [
        ['path' => 'images/Delicacies/new/945605158_1156558143627983_955042313692085393_n.jpg', 'caption' => 'Appetizers', 'alt' => 'Menu poster for appetizers and seafood street bites'],
        ['path' => 'images/Delicacies/new/945684710_1482841363954419_192972064984919416_n.jpg', 'caption' => 'Main Courses', 'alt' => 'Menu poster for chicken, pork, and solo meals with rice'],
        ['path' => 'images/Delicacies/new/946718364_30045290848396715_2558608439542998039_n.jpg', 'caption' => 'Soups & Noodles', 'alt' => 'Menu poster for soups, pasta, and noodles'],
        ['path' => 'images/Delicacies/new/948825996_985190947725446_1684439762058464719_n.jpg', 'caption' => 'Sisig & Meals', 'alt' => 'Menu poster for sisig platters and rice meals'],
        ['path' => 'images/Delicacies/new/952515906_4561866910745809_7712281254712081936_n.jpg', 'caption' => 'Silog', 'alt' => 'Menu poster for silog meals with eggs and rice'],
        ['path' => 'images/Delicacies/new/946718394_1011926368179493_2436720688833143706_n.jpg', 'caption' => 'Snacks & Seafood', 'alt' => 'Menu poster for sandwiches, burgers, and seafood'],
        ['path' => 'images/Delicacies/beverages.jpg', 'caption' => 'Beverages', 'alt' => 'Beverages menu with drink options and prices'],
    ],

    'christmas_packages' => [
        [
            'path' => 'images/promos/945636683_1012421671940580_8475577195425520507_n.jpg',
            'caption' => 'Christmas Barkada Package',
            'alt' => 'Christmas Barkada Package poster with meal inclusions, the Umbrella Cottage, and cottage hours',
            'price' => '₱3,599',
            'guests' => 'For 9 guests',
            'description' => 'Includes a meal, iced tea, resort entry, pool access, and use of the Umbrella Cottage.',
        ],
        [
            'path' => 'images/promos/945605152_1511189680949308_6309057877416140185_n.jpg',
            'caption' => 'Christmas Group Package',
            'alt' => 'Christmas Group Package poster with meal inclusions, the Bruce/Kryzia Cottage, and cottage hours',
            'price' => '₱4,999',
            'guests' => 'For 15 guests',
            'description' => 'Includes a meal, iced tea, resort entry, pool access, and use of the Bruce/Kryzia Cottage.',
        ],
    ],

    'catering_promo' => [
        'path' => 'images/promos/950698040_1175973398251103_2140907047229428987_n.jpg',
        'caption' => 'In-house catering',
        'alt' => 'In-house catering poster with the Budget, Standard, and Premium menus and their inclusions',
    ],

    'reception_photos' => [
        ['path' => 'images/Reception/Reception.jpeg', 'alt' => 'Outside the reception building, with a thatched awning over the doorway and plants along the front', 'caption' => 'Reception entrance'],
        ['path' => 'images/Reception/ReceptionHD.jpeg', 'alt' => 'Wooden reception counter displaying the SakaBudoy logo, with a glass cabinet on the left', 'caption' => 'Reception counter'],
    ],

    'pages' => [
        'accommodations' => [
            'nav' => 'Accommodations',
            'title' => 'Overnight Rooms',
            'intro' => 'Stay overnight at SakaBudoy Mountain Resort.',
        ],
        'facilities' => [
            'nav' => 'Facilities',
            'title' => 'Resort Facilities',
            'intro' => 'Take a swim with a view of Tañon Strait, spend time at the restaurant, or gather in the function hall.',
        ],
        'restaurant' => [
            'nav' => 'Dining',
            'title' => 'Dining',
            'intro' => 'See the covered tables and outdoor seating at the resort restaurant.',
        ],
        'contact' => [
            'nav' => 'Contact',
            'title' => 'Contact & Reservations',
            'intro' => 'Browse bookable spaces and send a reservation request for the resort to review.',
        ],
        'about' => [
            'nav' => 'About us',
            'title' => 'About Us',
            "intro" => "SakaBudoy Mountain Resort is in Barangay Malusay, Guihulngan City. From the resort’s swimming pool, look out over {$strait}.",
        ],
    ],

    'highlights' => [
        ['title' => 'Swimming Pool', 'route' => 'facilities', 'photo' => 'images/bcd0f4a2-124e-43ef-ba27-876dfd8f78ae.jpg', 'preview' => 'images/previews/resort-pool', 'alt' => 'Swimming pool beside a colorful stone deck with loungers and palm trees', 'description' => 'Take a dip overlooking Tañon Strait.'],
        ['title' => 'Overnight Rooms', 'featured' => true, 'route' => 'accommodations', 'photo' => 'images/Rooms/web/Room2.webp', 'alt' => 'A bed beside a small table and chairs in Room 2', 'photo_caption' => 'Room 2', 'description' => 'Stay a little longer in Malusay.'],
        ['title' => 'Function Hall', 'route' => 'facilities', 'anchor' => '#host-an-event', 'photo' => 'images/Scenery/Eppie Hall for Events.jpeg', 'preview' => 'images/previews/event-setup', 'alt' => 'Tables and chairs arranged for a gathering in the function hall', 'description' => 'Gather with your group at the resort.'],
        ['title' => 'Dining', 'route' => 'restaurant', 'photo' => 'images/132087d6-3eed-4a25-bb4e-2b88fefd8b1b.jpg', 'alt' => 'Pizza on a wicker table next to the swimming pool', 'description' => 'Sit down for a meal during your visit.'],
    ],

    'experiences' => [
        [
            'route' => 'accommodations',
            'title' => 'Make it an overnight stay',
            'description' => 'Spend the night in Barangay Malusay and give yourself more time to swim and enjoy the view.',
            'photo' => 'images/garden-seating.jpg',
            'alt' => 'A seating area framed by palm fronds in the resort garden',
            'photo_caption' => 'Resort garden',
            'link' => 'View Accommodations',
        ],
        [
            'route' => 'restaurant',
            'title' => 'Take a break for a meal',
            'description' => 'Stop by the resort restaurant for a meal between swims or while spending the day in Malusay.',
            'photo' => 'images/Dining/Dining2.jpeg',
            'preview' => 'images/previews/covered-dining',
            'alt' => 'Tables under hanging lanterns overlooking the hillside and sea',
            'photo_caption' => 'Covered dining area',
            'link' => 'Explore dining',
        ],
        [
            'route' => 'facilities',
            'anchor' => '#host-an-event',
            'label' => 'Private gatherings',
            'title' => 'Get together in Malusay',
            'description' => 'Host your next gathering in the function hall. '.$catering,
            'photo' => 'images/resort-garden.jpg',
            'alt' => 'Colorful I Love Budoy sign and a seating area on the resort grounds',
            'photo_caption' => 'Resort grounds',
            'link' => 'Host an event',
        ],
    ],
];

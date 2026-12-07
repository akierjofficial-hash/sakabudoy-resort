<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listing_rates', function (Blueprint $table) {
            $table->string('category', 12)->default('room');
            $table->string('name')->default('');
            $table->text('description')->nullable();
            $table->string('rate_unit', 80)->nullable();
            $table->string('status', 12)->default('draft');
            $table->boolean('was_published')->default(false);
            $table->json('photos')->nullable();
            $table->unsignedInteger('position')->default(0);
        });

        // Backfill older rate rows only. Fresh databases have no listings.
        $snapshot = <<<'JSON'
[
    {
        "key": "rooms-1-2",
        "category": "room",
        "name": "Rooms 1 & 2",
        "description": "Each room accommodates 2 guests and has an in-room CR. Photos show Room 2.",
        "rate_unit": "per room per night",
        "photos": [
            {
                "path": "images/Rooms/web/Room2.webp",
                "alt": "A bed beside a small table and chairs",
                "caption": "Room 2"
            },
            {
                "path": "images/Rooms/web/room2pic2.webp",
                "alt": "A closer view of the bed and table",
                "caption": "Room 2"
            }
        ]
    },
    {
        "key": "room-3",
        "category": "room",
        "name": "Room 3 · Family/Barkada Room",
        "photos": [
            {
                "path": "images/Rooms/web/FamilyRoom.webp",
                "alt": "Two beds beside a striped curtain",
                "caption": "Room 3 · Family/Barkada Room"
            }
        ]
    },
    {
        "key": "non-aircon-room",
        "category": "room",
        "name": "Non-Aircon Room",
        "description": "Accommodates 2 guests and has an in-room CR.",
        "photos": [
            {
                "path": "images/Rooms/web/NonAirconRoom.webp",
                "alt": "A bed next to a patterned wall and curtain",
                "caption": "Non-Aircon Room"
            }
        ]
    },
    {
        "key": "triangle-rooms",
        "category": "room",
        "name": "Triangle Rooms 6 & 7",
        "description": "Each room accommodates 2 guests. These rooms are non-aircon and have no in-room CR.",
        "photos": [
            {
                "path": "images/Rooms/web/TriangleRoom.webp",
                "alt": "An A-frame cabin with steps in the garden",
                "caption": "Triangle room type · Exterior"
            }
        ]
    },
    {
        "key": "umbrella-cottage",
        "category": "cottage",
        "name": "Umbrella Cottage",
        "photos": [
            {
                "path": "images/Cottages/UmbrellaCottage1.jpeg",
                "alt": "A covered picnic table and benches on the resort lawn",
                "caption": "Umbrella Cottage"
            }
        ]
    },
    {
        "key": "mushroom-table",
        "category": "cottage",
        "name": "Mushroom Table",
        "photos": []
    },
    {
        "key": "sheila-cottage",
        "category": "cottage",
        "name": "Sheila Cottage",
        "photos": []
    },
    {
        "key": "lionel-kris",
        "category": "cottage",
        "name": "Lionel/Kris",
        "photos": []
    },
    {
        "key": "kryzia-bruce",
        "category": "cottage",
        "name": "Kryzia/Bruce",
        "photos": []
    },
    {
        "key": "eppie-hall",
        "category": "event",
        "name": "Eppie Hall",
        "photos": [
            {
                "path": "images/Scenery/Eppie Hall for Events.jpeg",
                "preview": "images/previews/event-setup",
                "caption": "Covered space set up for a gathering",
                "alt": "Tables dressed in white and red under a covered space decorated with colorful lanterns"
            }
        ]
    },
    {
        "key": "budoy-hall",
        "category": "event",
        "name": "Budoy Hall",
        "photos": [
            {
                "path": "images/Scenery/BudoyHall.jpeg",
                "preview": "images/previews/event-exterior",
                "caption": "Exterior with garden steps",
                "alt": "A wooden building and covered area above a garden with stone steps"
            }
        ]
    },
    {
        "key": "stage",
        "category": "event",
        "name": "Stage",
        "photos": []
    }
]
JSON;
        foreach (json_decode($snapshot, true, flags: JSON_THROW_ON_ERROR) as $position => $listing) {
            $key = $listing['key'];
            unset($listing['key']);
            $listing['photos'] = json_encode($listing['photos'], JSON_THROW_ON_ERROR);
            DB::table('listing_rates')->where('key', $key)->update($listing + [
                'status' => 'published',
                'was_published' => true,
                'position' => $position,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('listing_rates', function (Blueprint $table) {
            $table->dropColumn(['category', 'name', 'description', 'rate_unit', 'status', 'was_published', 'photos', 'position']);
        });
    }
};

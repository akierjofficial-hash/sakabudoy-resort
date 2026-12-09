<?php

namespace Tests\Feature;

use App\Models\BookableSpace;
use App\Models\ListingRate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ListingRateTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_range_displays_both_numbers_and_creates_a_space_with_the_upper_limit(): void
    {
        $room = $this->publishedListing('Family Room', 'room', '4500');
        $this->actingAs(User::factory()->create(['role' => User::MANAGER]));
        $edit = route('staff.listing-rates.details', $room);
        $data = ['name' => $room->name, 'category' => 'room', 'status' => 'published', 'photo_version' => $room->photoVersion()];
        foreach (['10-8', '0-10', 'eight'] as $invalid) {
            $this->patchJson($edit, $data + ['capacity' => $invalid])->assertJsonValidationErrors('capacity');
        }
        $this->patch($edit, $data + ['capacity' => '8-10'])->assertSessionHasNoErrors();
        $this->get(route('accommodations'))->assertOk()->assertSee('8–10 guests');
        $this->post(route('staff.spaces.store'), ['listing_key' => $room->key])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookable_spaces', ['listing_key' => $room->key, 'capacity' => 10]);
        $this->patch($edit, $data + ['capacity' => 6])->assertSessionHasNoErrors();
        $this->assertSame('6', $room->fresh()->capacityDisplay());
    }

    public function test_fresh_catalog_starts_empty(): void
    {
        $this->assertDatabaseCount('listing_rates', 0);
        $this->actingAs(User::factory()->create(['role' => User::OWNER]))
            ->get(route('staff.listing-rates.index'))->assertOk()->assertSee('No listings yet');
    }

    public function test_manager_can_publish_a_messenger_only_cottage_without_a_fixed_price(): void
    {
        $messenger = 'https://m.me/example-resort';
        config(['resort.messenger_url' => $messenger]);
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $this->actingAs($manager);
        $fields = ['name' => 'Test Inquiry Cottage', 'category' => 'cottage', 'price_on_request' => '1'];
        $create = route('staff.listing-rates.store');
        $this->postJson($create, array_replace($fields, ['category' => 'room']))->assertJsonValidationErrors('regular_rate');
        $this->postJson($create, array_replace($fields, ['price_on_request' => '0']))->assertJsonValidationErrors('regular_rate');
        $this->post($create, $fields)->assertSessionHasNoErrors();
        $listing = ListingRate::sole();
        $this->assertNull($listing->regular_rate);
        $this->get(route('facilities'))->assertDontSee($listing->name);

        $edit = route('staff.listing-rates.details', $listing);
        $fields += ['photo_version' => $listing->photoVersion(), 'status' => 'published'];
        $this->patch($edit, $fields)->assertSessionHasNoErrors();
        $this->get(route('staff.listing-rates.index'))->assertSee('Price on request via Messenger');
        $this->post(route('staff.spaces.store'), ['listing_key' => $listing->key])->assertSessionHasNoErrors();
        $space = BookableSpace::sole();
        $this->publishedListing('Fixed Price Cottage', 'cottage', '450');

        $guest = User::factory()->create();
        $this->actingAs($guest)->get(route('facilities'))->assertOk()->assertSee($listing->name)
            ->assertSee('Ask on Messenger for price and availability')->assertSee('href="'.$messenger.'"', false)
            ->assertSee('₱450');
        $this->get(route('availability'))->assertOk()->assertDontSee($space->name);
        $this->travelTo(CarbonImmutable::parse('2032-06-10T00:00:00Z'));
        $window = [
            'bookable_space_id' => $space->id, 'party_size' => 2,
            'starts_at' => '2032-06-11T09:00', 'ends_at' => '2032-06-11T10:00',
        ];
        $this->postJson(route('booking-requests.store'), $window + ['idempotency_key' => (string) Str::uuid()])
            ->assertJsonValidationErrors('bookable_space_id');
        $this->assertDatabaseCount('booking_requests', 0);

        $this->actingAs($manager)->post(route('staff.bookings.offline.store'), $window + [
            'source' => 'messenger', 'offline_guest_name' => 'Test Guest', 'offline_guest_contact' => 'Test Messenger account',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('booking_requests', ['bookable_space_id' => $space->id, 'status' => 'confirmed']);

        $fields = array_replace($fields, ['photo_version' => $listing->fresh()->photoVersion(), 'price_on_request' => '0']);
        $this->patchJson($edit, $fields)->assertJsonValidationErrors('regular_rate');
        $this->patch($edit, $fields + ['regular_rate' => '550'])->assertSessionHasNoErrors();
        $this->get(route('facilities'))->assertSee('₱550')->assertDontSee('Ask on Messenger for price and availability');
        $this->get(route('availability'))->assertSee($space->name);
    }

    public function test_manager_can_create_upload_publish_and_archive_a_listing(): void
    {
        Storage::fake('local');
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $fields = ['name' => 'Test Garden Room', 'category' => 'room', 'description' => 'Garden view.', 'regular_rate' => '2000'];
        $this->actingAs($manager)->postJson(route('staff.listing-rates.store'), array_replace($fields, ['regular_rate' => 'per night']))
            ->assertUnprocessable()->assertJsonValidationErrors('regular_rate');
        $this->actingAs($manager)->post(route('staff.listing-rates.store'), $fields)->assertRedirect();
        $listing = ListingRate::where('name', $fields['name'])->sole();
        $this->assertSame('2000.00', $listing->regular_rate);
        $edit = route('staff.listing-rates.details', $listing);
        $this->get(route('staff.listing-rates.edit', $listing))->assertOk()->assertSee('Upload photos');
        $this->get(route('accommodations'))->assertDontSee($fields['name']);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+gvTQAAAAASUVORK5CYII=');
        $this->patch($edit, $fields + [
            'status' => 'draft', 'photo_version' => $listing->photoVersion(),
            'image' => UploadedFile::fake()->createWithContent('room.png', $png), 'image_alt' => 'Garden room photo',
        ])->assertRedirect(route('staff.listing-rates.edit', $listing));
        $listing->refresh();
        $photo = $listing->photos[0]['path'];
        Storage::disk('local')->assertExists($photo);
        $this->get('/'.$photo)->assertOk();
        $this->actingAs(User::factory()->create())->get('/'.$photo)->assertNotFound();
        $this->patch($edit, $fields)->assertForbidden();

        $this->actingAs($manager)->patch($edit, $fields + ['status' => 'published', 'photo_version' => $listing->photoVersion()])->assertRedirect();
        $this->actingAs(User::factory()->create())->get(route('accommodations'))->assertOk()
            ->assertSee($fields['name'])->assertSee('Garden room photo');
        $this->get('/'.$photo)->assertOk();
        $this->actingAs($manager)->patch($edit, $fields + ['status' => 'archived', 'photo_version' => $listing->photoVersion()])->assertRedirect();
        $this->get(route('accommodations'))->assertDontSee($fields['name']);
        $this->get(route('staff.listing-rates.index'))->assertOk()->assertDontSee($fields['name']);
        $this->get(route('staff.listing-rates.index', ['archived' => 1]))->assertOk()->assertSee($fields['name']);
        $this->patch($edit, $fields + ['status' => 'draft', 'photo_version' => $listing->photoVersion()])->assertRedirect();
        $this->delete(route('staff.listing-rates.destroy', $listing))->assertForbidden();
        $this->assertDatabaseHas('listing_rates', ['key' => $listing->key]);

        $this->post(route('staff.listing-rates.store'), ['name' => 'Unused draft', 'category' => 'event', 'regular_rate' => '1500'])->assertRedirect();
        $draft = ListingRate::where('name', 'Unused draft')->sole();
        $this->delete(route('staff.listing-rates.destroy', $draft))->assertRedirect(route('staff.listing-rates.index'));
        $this->assertDatabaseMissing('listing_rates', ['key' => $draft->key]);
    }

    public function test_listing_photos_can_be_saved_without_alt_text_or_caption(): void
    {
        Storage::fake('local');
        $room = $this->publishedListing('Garden Room', 'room', '2000');
        $fields = ['name' => $room->name, 'category' => $room->category, 'status' => $room->status];
        $edit = route('staff.listing-rates.details', $room);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+gvTQAAAAASUVORK5CYII=');

        $this->actingAs(User::factory()->create(['role' => User::MANAGER]))->patch($edit, $fields + [
            'photo_version' => $room->photoVersion(),
            'images' => [
                UploadedFile::fake()->createWithContent('room.png', $png),
                UploadedFile::fake()->createWithContent('room-view.png', $png),
            ],
        ])->assertSessionHasNoErrors();
        $room->refresh();
        $this->assertSame('Garden Room', $room->photos[0]['alt']);
        $this->assertCount(2, $room->photos);
        Storage::disk('local')->assertExists(array_column($room->photos, 'file'));
        $files = Storage::disk('local')->allFiles();
        $this->patch($edit, $fields + [
            'photo_version' => $room->photoVersion(),
            'images' => array_fill(0, 11, UploadedFile::fake()->createWithContent('extra.png', $png)),
        ])->assertSessionHasErrors('images');
        $this->assertSame($files, Storage::disk('local')->allFiles());
        $this->assertCount(2, $room->fresh()->photos);
        $this->assertNull($room->photos[0]['caption']);

        $this->patch($edit, $fields + [
            'photo_version' => $room->photoVersion(),
            'photos' => [['order' => 1, 'alt' => '', 'caption' => '']],
        ])->assertSessionHasNoErrors();
        $this->assertNull($room->fresh()->photos[0]['caption']);
        $this->get(route('accommodations'))->assertOk()->assertSee('alt="Garden Room"', false);
    }

    public function test_staff_can_edit_rates_and_guests_cannot(): void
    {
        $list = route('staff.listing-rates.index');
        $cottage = $this->publishedListing('Umbrella Cottage', 'cottage', '350');
        $this->publishedListing('Eppie Hall', 'event', '3500');
        $this->publishedListing('Budoy Hall', 'event');
        $update = route('staff.listing-rates.update', $cottage);
        $data = [
            'regular_rate' => '375.50', 'published' => '1',
            'promo_rate' => null, 'promo_starts_on' => null, 'promo_ends_on' => null,
        ];

        $this->get($list)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($list)->assertForbidden();
        $this->patch($update, $data)->assertForbidden();
        foreach ([User::OWNER, User::MANAGER] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get($list)
                ->assertOk()->assertSee('Umbrella Cottage')->assertSee('Eppie Hall');
            $this->patch($update, $data)->assertRedirect($list);
        }
        $this->get(route('facilities'))->assertOk()->assertSee('₱375.50');
        $this->patch($update, array_replace($data, ['published' => '0']))->assertRedirect($list);
        $this->get(route('facilities'))->assertOk()->assertSee('Umbrella Cottage')
            ->assertSee('Contact us for the rate')->assertDontSee('₱375.50');
        $this->get(route('facilities'))->assertOk()->assertSee('₱3,500')->assertSee('Budoy Hall');
    }

    public function test_promo_applies_only_during_its_manila_window_and_requires_valid_dates_and_rate(): void
    {
        $this->actingAs(User::factory()->create(['role' => User::MANAGER]));
        $room = $this->publishedListing('Garden Room', 'room', '2000');
        $update = route('staff.listing-rates.update', $room);
        $data = [
            'regular_rate' => '2000', 'published' => '1', 'promo_rate' => '1700',
            'promo_starts_on' => '2032-06-10', 'promo_ends_on' => '2032-06-11',
        ];
        $this->patchJson($update, array_replace($data, ['promo_rate' => 2200, 'promo_ends_on' => '2032-06-09']))
            ->assertUnprocessable()->assertJsonValidationErrors(['promo_rate', 'promo_ends_on']);
        $this->assertNull($room->fresh()->promo_rate);
        $this->patch($update, $data)->assertRedirect();

        foreach ([
            '2032-06-09T15:59:59Z' => false,
            '2032-06-09T16:00:00Z' => true,
            '2032-06-11T15:59:59Z' => true,
            '2032-06-11T16:00:00Z' => false,
        ] as $instant => $active) {
            $this->travelTo(CarbonImmutable::parse($instant));
            $this->get(route('accommodations'))->assertOk()
                ->assertSee($active ? '₱1,700' : '₱2,000')
                ->assertDontSee($active ? '₱2,000' : '₱1,700');
        }
    }

    public function test_staff_can_edit_and_remove_a_promo_separately_from_the_regular_rate(): void
    {
        $room = $this->publishedListing('Garden Room', 'room', '2000');
        $list = route('staff.listing-rates.index');
        $update = route('staff.listing-rates.update', $room);
        $this->actingAs(User::factory()->create(['role' => User::MANAGER]));
        $this->get($list)->assertOk()->assertSee('Add promo');

        $this->patch($update, ['section' => 'promo', 'promo_rate' => '1700',
            'promo_starts_on' => '2032-06-10', 'promo_ends_on' => '2032-06-11',
        ])->assertRedirect($list);
        $this->assertSame('2000.00', $room->fresh()->regular_rate);
        $this->get($list)->assertOk()->assertSee('Edit promo')->assertSee('Scheduled');

        $this->patchJson($update, ['section' => 'price', 'regular_rate' => '1500', 'published' => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors(['promo_rate']);
        $this->patch($update, ['section' => 'price', 'regular_rate' => '2200', 'published' => '1'])->assertRedirect($list);
        $this->assertSame('1700.00', $room->fresh()->promo_rate);

        $this->patch($update, ['section' => 'remove-promo'])->assertRedirect($list);
        $this->assertDatabaseHas('listing_rates', [
            'key' => $room->key, 'regular_rate' => '2200', 'promo_rate' => null,
            'promo_starts_on' => null, 'promo_ends_on' => null,
        ]);
        $this->get($list)->assertOk()->assertSee('Add promo');
    }

    private function publishedListing(string $name, string $category, ?string $rate = null): ListingRate
    {
        return ListingRate::forceCreate([
            'key' => str($name)->slug()->toString(),
            'name' => $name,
            'category' => $category,
            'status' => 'published',
            'was_published' => true,
            'regular_rate' => $rate,
        ]);
    }
}

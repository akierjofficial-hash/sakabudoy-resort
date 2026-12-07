<?php

namespace Tests\Feature;

use App\Models\BookableSpace;
use App\Models\BookingRequest;
use App\Models\ListingRate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class BookableSpaceManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $manager;

    private User $guestUser;

    private BookableSpace $space;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2032-06-10T02:00:00Z'));
        $this->owner = User::factory()->create(['role' => User::OWNER]);
        $this->manager = User::factory()->create(['role' => User::MANAGER]);
        $this->guestUser = User::factory()->create();
        $this->space = BookableSpace::create(['name' => 'Cottage East', 'type' => 'cottage', 'capacity' => 8]);
    }

    public function test_owners_and_managers_can_open_spaces_but_guests_cannot_read_or_write_them(): void
    {
        foreach ([$this->owner, $this->manager] as $staff) {
            $this->actingAs($staff)->get(route('staff.overview'))->assertOk()->assertSee('Bookable spaces');
            $this->get(route('staff.spaces.index'))->assertOk()->assertSee('Cottage East');
            $this->get(route('staff.spaces.edit', $this->space))->assertOk();
        }

        $this->actingAs($this->guestUser);
        $this->get(route('staff.spaces.index'))->assertForbidden();
        $this->get(route('staff.spaces.edit', $this->space))->assertForbidden();
        $this->post(route('staff.spaces.store'))->assertForbidden();
        $this->patch(route('staff.spaces.update', $this->space))->assertForbidden();
        $this->post(route('staff.spaces.deactivate', $this->space))->assertForbidden();
        $this->post(route('staff.spaces.reactivate', $this->space))->assertForbidden();
    }

    public function test_staff_can_use_a_published_listing_for_independent_spaces(): void
    {
        $listing = ListingRate::forceCreate(['key' => 'halls', 'name' => 'Garden Hall', 'category' => 'event', 'status' => 'published']);
        $data = ['listing_key' => $listing->key, 'type' => 'room'];
        $this->actingAs($this->manager)->get(route('staff.spaces.index'))->assertSee('Garden Hall');
        $this->postJson(route('staff.spaces.store'), $data)->assertUnprocessable()->assertJsonValidationErrors('listing_key');
        $listing->update(['capacity' => 40]);
        $this->post(route('staff.spaces.store'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookable_spaces', ['listing_key' => 'halls', 'name' => 'Garden Hall', 'type' => 'event venue', 'capacity' => 40]);
        $this->post(route('staff.spaces.store'), $data + ['name' => 'Second Hall', 'capacity' => 999])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('bookable_spaces', ['name' => 'Second Hall', 'capacity' => 40]);
        $this->assertSame(2, BookableSpace::where('listing_key', 'halls')->count());
        $listing->update(['status' => 'archived']);
        $this->postJson(route('staff.spaces.store'), $data)->assertUnprocessable()->assertJsonValidationErrors('listing_key');
    }

    public function test_only_cottages_can_open_for_bookings_without_a_capacity(): void
    {
        $this->actingAs($this->manager);
        foreach (['room', 'event venue'] as $type) {
            $this->postJson(route('staff.spaces.store'), ['name' => 'New space', 'type' => $type])
                ->assertJsonValidationErrors('capacity');
        }
        ListingRate::forceCreate(['key' => 'umbrella', 'name' => 'Umbrella Cottage', 'category' => 'cottage', 'status' => 'published']);
        $this->post(route('staff.spaces.store'), ['listing_key' => 'umbrella'])->assertSessionHasNoErrors();
        $space = BookableSpace::where('listing_key', 'umbrella')->sole();
        $this->assertNull($space->capacity);
        $this->actingAs($this->guestUser)->get(route('availability'))->assertSee('No fixed guest limit');
        $this->post(route('booking-requests.store'), [
            'bookable_space_id' => $space->id, 'party_size' => 45, 'starts_at' => '2032-06-11T09:00',
            'ends_at' => '2032-06-11T15:00', 'idempotency_key' => (string) Str::uuid(),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('booking_requests', ['bookable_space_id' => $space->id, 'party_size' => 45]);
    }

    public function test_staff_can_update_the_public_pool_rate(): void
    {
        $url = route('staff.listing-rates.admission', 'pool_day');
        $this->actingAs($this->guestUser)->patch($url, ['adult' => 105, 'child' => 85])->assertForbidden();
        $this->actingAs($this->manager)->patchJson($url, ['adult' => -1, 'child' => 85])->assertJsonValidationErrors('adult');
        $this->patch($url, ['adult' => 105, 'child' => 85])->assertSessionHasNoErrors();
        $this->get(route('facilities'))->assertOk()->assertSee('₱105.00')->assertSee('₱85.00')->assertSee('6–9 PM');
    }

    public function test_picker_only_offers_listings_still_to_add(): void
    {
        foreach (['room-1' => 'Room 1', 'room-2' => 'Room 2', 'east' => 'Cottage East'] as $key => $name) {
            ListingRate::forceCreate(['key' => $key, 'name' => $name, 'category' => 'room', 'status' => 'published', 'capacity' => 2]);
        }
        $this->actingAs($this->manager)->post(route('staff.spaces.store'), ['listing_key' => 'room-1'])->assertSessionHasNoErrors();
        $room = BookableSpace::where('listing_key', 'room-1')->sole();
        foreach ([true, false] as $active) {
            $room->update(['is_active' => $active]);
            $this->get(route('staff.spaces.index'))->assertOk()->assertSeeText('Room 1')
                ->assertDontSee('value="room-1"', false)->assertDontSee('value="east"', false)
                ->assertSee('value="room-2"', false);
        }
    }

    public function test_manager_can_add_edit_deactivate_and_reactivate_spaces(): void
    {
        $this->actingAs($this->manager)->post(route('staff.spaces.store'), ['name' => 'Cottage West', 'type' => 'cottage', 'capacity' => 5, 'is_active' => false])
            ->assertRedirect();
        $west = BookableSpace::where('name', 'Cottage West')->sole();
        $this->assertTrue($west->is_active);
        $this->patch(route('staff.spaces.update', $west), ['name' => 'West Cottage', 'capacity' => 6, 'type' => 'room', 'is_active' => false])
            ->assertRedirect(route('staff.spaces.edit', $west));
        $this->assertDatabaseHas('bookable_spaces', ['id' => $west->id, 'name' => 'West Cottage', 'capacity' => 6, 'type' => 'cottage', 'is_active' => true]);
        $this->post(route('staff.spaces.deactivate', $west))->assertRedirect();
        $this->get(route('staff.spaces.index'))->assertSee('West Cottage')->assertSee('Inactive');
        $this->get(route('availability'))->assertDontSee('West Cottage');
        $this->post(route('staff.spaces.reactivate', $west))->assertRedirect();
        $this->get(route('availability'))->assertSee('West Cottage');
    }

    public function test_deactivation_displays_conflicts_and_preserves_the_schedule(): void
    {
        $confirmed = $this->booking('confirmed', 4, '2032-06-10 01:00', '2032-06-10 03:00');
        $ended = $this->booking('confirmed', 4, '2032-06-10 00:00', '2032-06-10 01:00');
        $block = $this->space->calendarBlocks()->create([
            'starts_at' => '2032-06-10 04:00:00', 'ends_at' => '2032-06-10 05:00:00',
            'reason' => 'maintenance', 'created_by' => $this->owner->id, 'created_at' => now()->subDay(),
        ]);
        $expired = $this->space->calendarBlocks()->create([
            'starts_at' => '2032-06-09 22:00:00', 'ends_at' => '2032-06-10 00:00:00',
            'reason' => 'private_use', 'created_by' => $this->owner->id, 'created_at' => now()->subDay(),
        ]);
        $this->actingAs($this->owner)->get(route('staff.spaces.edit', $this->space))->assertOk()
            ->assertSee('Confirmed booking #'.$confirmed->id)->assertDontSee('Confirmed booking #'.$ended->id)
            ->assertSee('Calendar block #'.$block->id)->assertDontSee('Calendar block #'.$expired->id)
            ->assertDontSee('Deactivate space');
        $this->postJson(route('staff.spaces.deactivate', $this->space))
            ->assertUnprocessable()->assertJsonValidationErrors('space');
        $this->assertTrue($this->space->fresh()->is_active);

        $this->actingAs($this->manager)->post(route('staff.bookings.cancel', $confirmed), ['confirm' => '1'])->assertRedirect();
        $this->actingAs($this->manager)->postJson(route('staff.spaces.deactivate', $this->space))
            ->assertUnprocessable()->assertJsonValidationErrors('space');
        $this->actingAs($this->manager)->post(route('staff.blocks.release', $block))->assertRedirect();
        $this->actingAs($this->owner)->post(route('staff.spaces.deactivate', $this->space))->assertRedirect();
        $this->assertFalse($this->space->fresh()->is_active);
        $this->assertSame(BookingRequest::CONFIRMED, $ended->fresh()->status);
        $this->assertSame(BookingRequest::CANCELLED, $confirmed->fresh()->status);
        $this->assertDatabaseHas('calendar_blocks', ['id' => $block->id, 'released_by' => $this->manager->id]);
        $this->assertDatabaseHas('calendar_blocks', ['id' => $expired->id, 'released_at' => null]);
    }

    public function test_inactive_space_rejects_new_booking_actions_but_keeps_pending_requests_and_retries(): void
    {
        $data = [
            'bookable_space_id' => $this->space->id, 'party_size' => 6,
            'starts_at' => '2032-06-11T10:00', 'ends_at' => '2032-06-11T12:00',
            'idempotency_key' => (string) Str::uuid(),
        ];
        $this->actingAs($this->guestUser)->post(route('booking-requests.store'), $data)->assertRedirect();
        $pending = BookingRequest::sole();
        $this->actingAs($this->owner)->post(route('staff.spaces.deactivate', $this->space))->assertRedirect();
        $this->actingAs($this->guestUser)->postJson(route('booking-requests.store'), array_replace($data, ['idempotency_key' => (string) Str::uuid()]))
            ->assertUnprocessable()->assertJsonValidationErrors('bookable_space_id');
        $this->post(route('booking-requests.store'), ['idempotency_key' => $data['idempotency_key']])
            ->assertRedirect(route('my-bookings.show', $pending));
        $this->get(route('availability'))->assertDontSee($this->space->name);
        $this->actingAs($this->manager)->get(route('staff.bookings.index'))->assertOk()->assertSee($this->space->name);
        $this->postJson(route('staff.bookings.confirm', $pending))->assertUnprocessable()->assertJsonValidationErrors('bookable_space_id');
        $this->postJson(route('staff.bookings.offline.store'), $data + [
            'source' => 'phone', 'offline_guest_name' => 'Offline Guest', 'offline_guest_contact' => 'offline@example.test',
        ])->assertUnprocessable()->assertJsonValidationErrors('bookable_space_id');
        $this->assertSame(BookingRequest::PENDING, $pending->fresh()->status);
        $this->assertDatabaseCount('booking_requests', 1);
        $this->post(route('staff.bookings.decline', $pending), ['confirm' => 'yes'])->assertRedirect();
        $this->assertSame(BookingRequest::DECLINED, $pending->fresh()->status);
    }

    public function test_capacity_cannot_drop_below_confirmed_party_size_with_time_remaining(): void
    {
        $booking = $this->booking('confirmed', 7, '2032-06-10 01:00', '2032-06-10 03:00');
        $this->booking('confirmed', 8, '2032-06-10 00:00', '2032-06-10 01:00');
        $pending = $this->booking('pending', 8, '2032-06-11 01:00', '2032-06-11 03:00');
        $this->actingAs($this->manager)->patchJson(route('staff.spaces.update', $this->space), ['name' => 'Updated Cottage', 'capacity' => 6])
            ->assertUnprocessable()->assertJsonValidationErrors('capacity');
        $this->assertDatabaseHas('bookable_spaces', ['id' => $this->space->id, 'name' => 'Cottage East', 'capacity' => 8]);
        $this->assertSame(BookingRequest::CONFIRMED, $booking->fresh()->status);
        $this->patch(route('staff.spaces.update', $this->space), ['name' => 'Updated Cottage', 'capacity' => 7])->assertRedirect();
        $this->assertSame(7, (int) $this->space->fresh()->capacity);
        $this->actingAs($this->manager)->postJson(route('staff.bookings.confirm', $pending))
            ->assertUnprocessable()->assertJsonValidationErrors('party_size');
        $this->assertSame(BookingRequest::PENDING, $pending->fresh()->status);
    }

    private function booking(string $status, int $partySize, string $start, string $end): BookingRequest
    {
        return $this->space->bookingRequests()->create([
            'guest_id' => $this->guestUser->id, 'status' => $status, 'party_size' => $partySize,
            'starts_at' => CarbonImmutable::parse($start, 'UTC'), 'ends_at' => CarbonImmutable::parse($end, 'UTC'),
            'idempotency_key' => (string) Str::uuid(),
        ]);
    }
}

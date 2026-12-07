<?php

namespace Tests\Feature;

use App\Models\BookableSpace;
use App\Models\BookingRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class AvailabilityEmptyStateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-12-03T00:00:00Z'));
    }

    public function test_facilities_leads_to_venue_only_availability_and_a_guest_can_request_a_venue(): void
    {
        $filter = ['type' => 'event venue'];
        BookableSpace::create(['name' => 'Test Cottage', 'type' => 'cottage', 'capacity' => 4]);

        $section = route('facilities').'#host-an-event';
        $this->get(route('events'))->assertMovedPermanently()->assertRedirect($section);
        $this->get(route('home'))->assertOk()->assertSee('href="'.$section.'"', false)
            ->assertDontSee('href="'.route('events').'"', false);
        $this->get(route('facilities'))->assertOk()
            ->assertSee('id="host-an-event"', false)->assertSee('Ask about an event')
            ->assertDontSee('Check venue availability');
        $this->get(route('availability', $filter))->assertOk()
            ->assertSee('Online event venue booking is currently unavailable.')
            ->assertDontSee('Test Cottage');

        $venue = BookableSpace::create(['name' => 'Test Function Hall', 'type' => 'event venue', 'capacity' => 60]);
        $this->get(route('facilities'))->assertOk()
            ->assertSee('href="'.route('availability', $filter).'"', false)
            ->assertSee('Check venue availability')->assertDontSee('Ask about an event');
        $window = $this->window('09:00', '17:00');
        $guest = User::factory()->create();
        $this->actingAs($guest)->get(route('availability', $filter + $window))->assertOk()
            ->assertSee('name="type" value="event venue"', false)
            ->assertSee('Test Function Hall')
            ->assertSee('Send booking request')
            ->assertDontSee('Test Cottage');
        $this->post(route('booking-requests.store'), $window + [
            'bookable_space_id' => $venue->id, 'party_size' => 30, 'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();
        $this->assertDatabaseHas('booking_requests', [
            'guest_id' => $guest->id, 'bookable_space_id' => $venue->id, 'status' => BookingRequest::PENDING,
        ]);
    }

    public function test_no_active_spaces_points_to_contact_with_or_without_a_date_search(): void
    {
        $space = BookableSpace::create(['name' => 'Inactive Cottage', 'type' => 'cottage', 'capacity' => 4]);
        $space->forceFill(['is_active' => false])->save();

        foreach ([[], $this->window('09:00', '17:00')] as $query) {
            $this->get(route('availability', $query))->assertOk()
                ->assertSee('Online booking is currently unavailable.')
                ->assertSee('href="'.route('contact').'#contact-reservations"', false)
                ->assertDontSee('No spaces are available for the full time you selected.')
                ->assertDontSee('Inactive Cottage');
        }
    }

    public function test_one_hour_confirmation_blocks_an_eight_hour_search_but_a_guest_can_request_a_clear_window(): void
    {
        $space = BookableSpace::create(['name' => 'Test Cottage', 'type' => 'cottage', 'capacity' => 4]);
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $this->actingAs($manager)->post(route('staff.bookings.offline.store'), $this->window('12:00', '13:00') + [
            'bookable_space_id' => $space->id,
            'party_size' => 2,
            'offline_guest_name' => 'Private Fixture Name',
            'offline_guest_contact' => 'private-fixture@example.test',
            'source' => 'phone',
        ])->assertRedirect();
        $confirmed = BookingRequest::sole();
        auth()->logout();

        $fullWindow = $this->window('09:00', '17:00');
        $fullSearch = route('availability', $fullWindow);
        $this->get($fullSearch)->assertOk()
            ->assertSee('No spaces are available for the full time you selected.')
            ->assertSee('Try a shorter window or a different date.')
            ->assertSee('href="#availability-starts_at"', false)
            ->assertSee('value="'.$fullWindow['starts_at'].'"', false)
            ->assertSee('value="'.$fullWindow['ends_at'].'"', false)
            ->assertDontSee('Online booking is currently unavailable.')
            ->assertDontSee('Test Cottage')
            ->assertDontSee('Private Fixture Name')
            ->assertDontSee('private-fixture@example.test');

        $guest = User::factory()->create();
        $clearWindow = $this->window('13:00', '15:00');
        $clearSearch = route('availability', $clearWindow);
        $this->actingAs($guest)->get($clearSearch)->assertOk()
            ->assertSee('Test Cottage')
            ->assertSee('Send booking request');
        $this->post(route('booking-requests.store'), $clearWindow + [
            'bookable_space_id' => $space->id, 'party_size' => 2, 'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect();
        $pending = BookingRequest::where('guest_id', $guest->id)->sole();
        $this->assertSame(BookingRequest::PENDING, $pending->status);
        $this->get(route('my-bookings.show', $pending))->assertOk()->assertSee('pending review');
        $this->get($clearSearch)->assertOk()->assertSee('Test Cottage')->assertSee('Send booking request');

        $this->actingAs($manager)->post(route('staff.bookings.confirm', $pending))
            ->assertRedirect(route('staff.bookings.show', $pending));
        $this->assertSame(BookingRequest::CONFIRMED, $pending->fresh()->status);
        $this->assertSame(BookingRequest::CONFIRMED, $confirmed->fresh()->status);
    }

    private function window(string $start, string $end): array
    {
        return ['starts_at' => '2026-12-04T'.$start, 'ends_at' => '2026-12-04T'.$end];
    }
}

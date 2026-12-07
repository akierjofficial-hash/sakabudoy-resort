<?php

namespace Tests\Feature;

use App\Models\BookableSpace;
use App\Models\BookingRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReservationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private BookableSpace $space;

    private User $guestUser;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2032-06-01T00:00:00Z'));
        $this->space = BookableSpace::create(['name' => 'Cottage A', 'type' => 'cottage', 'capacity' => 6]);
        $this->guestUser = User::factory()->create();
        $this->manager = User::factory()->create(['role' => User::MANAGER]);
    }

    public function test_staff_can_confirm_and_decline_and_only_confirmed_windows_affect_availability(): void
    {
        $pending = $this->websiteRequest();
        $overlapping = $this->websiteRequest();
        $adjacent = $this->websiteRequest('12:00', '13:00');
        $this->get($this->availability('10:00', '12:00'))->assertOk()->assertSee($this->space->name);

        $owner = User::factory()->create(['role' => User::OWNER]);
        $this->actingAs($owner)->get(route('staff.bookings.index'))->assertOk()->assertSee('Confirm')->assertSee('Decline');
        $this->post(route('staff.bookings.confirm', $pending))->assertRedirect(route('staff.bookings.show', $pending));
        $this->assertDatabaseHas('booking_events', [
            'booking_request_id' => $pending->id,
            'actor_id' => $owner->id,
            'action' => 'confirmed',
            'occurred_at' => '2032-06-01 00:00:00',
        ]);

        $this->actingAs($this->manager)
            ->from(route('staff.bookings.index'))
            ->post(route('staff.bookings.confirm', $overlapping))
            ->assertRedirect(route('staff.bookings.index'))->assertSessionHasErrors('booking');
        $this->assertSame(BookingRequest::PENDING, $overlapping->fresh()->status);
        $this->assertDatabaseMissing('booking_events', ['booking_request_id' => $overlapping->id]);
        $this->get(route('staff.bookings.index'))->assertSee('already has a confirmed reservation');
        $this->get($this->availability('11:00', '12:00'))->assertOk()->assertDontSee($this->space->name);
        $this->get($this->availability('12:00', '13:00'))->assertOk()->assertSee($this->space->name);

        $this->post(route('staff.bookings.confirm', $adjacent))->assertRedirect(route('staff.bookings.show', $adjacent));
        $this->post(route('staff.bookings.decline', $overlapping), ['confirm' => '1'])->assertRedirect(route('staff.bookings.show', $overlapping));
        $this->assertSame(BookingRequest::DECLINED, $overlapping->fresh()->status);
        $this->assertDatabaseHas('booking_events', ['booking_request_id' => $overlapping->id, 'actor_id' => $this->manager->id, 'action' => 'declined']);

        $this->actingAs($this->guestUser)->get(route('my-bookings.show', $pending))->assertOk()->assertSee('Confirmed');
        $this->get(route('my-bookings.show', $overlapping))->assertOk()->assertSee('Declined');
    }

    public function test_offline_and_website_reservations_conflict_in_both_directions(): void
    {
        $website = $this->websiteRequest();
        $this->actingAs($this->manager)->get(route('staff.bookings.offline.create'))->assertOk()->assertSee('Messenger');
        $this->post(route('staff.bookings.offline.store'), $this->offline('10:00', '12:00'))->assertRedirect();
        $offline = BookingRequest::where('source', 'messenger')->sole();
        $this->assertNull($offline->guest_id);
        $this->assertSame(BookingRequest::CONFIRMED, $offline->status);
        $this->assertDatabaseHas('booking_events', ['booking_request_id' => $offline->id, 'actor_id' => $this->manager->id, 'action' => 'offline_created']);
        $this->get(route('staff.bookings.show', $offline))->assertOk()->assertSee('Guest without a website account')->assertSee('guest@example.test');
        $this->get(route('staff.bookings.index', ['status' => 'confirmed']))->assertOk()->assertSee('guest@example.test');
        $this->postJson(route('staff.bookings.confirm', $website))->assertUnprocessable()->assertJsonValidationErrors('booking');
        $this->assertSame(BookingRequest::PENDING, $website->fresh()->status);

        $adjacent = $this->websiteRequest('12:00', '14:00');
        $this->actingAs($this->manager)->post(route('staff.bookings.confirm', $adjacent))->assertRedirect();
        $this->postJson(route('staff.bookings.offline.store'), $this->offline('13:00', '15:00'))
            ->assertUnprocessable()->assertJsonValidationErrors('booking');
        $this->assertDatabaseCount('booking_requests', 3);

        $otherSpace = BookableSpace::create(['name' => 'Cottage B', 'type' => 'cottage', 'capacity' => 6]);
        $this->post(route('staff.bookings.offline.store'), array_replace($this->offline('10:00', '12:00'), ['bookable_space_id' => $otherSpace->id]))
            ->assertRedirect();

        auth()->logout();
        $this->get($this->availability('10:00', '12:00'))->assertOk()
            ->assertDontSee('Guest without a website account')->assertDontSee('guest@example.test');
    }

    public function test_failed_reschedule_keeps_original_window_and_cancellation_releases_slot(): void
    {
        $booking = $this->websiteRequest();
        $this->actingAs($this->manager)->post(route('staff.bookings.confirm', $booking))->assertRedirect();
        $this->post(route('staff.bookings.offline.store'), $this->offline('14:00', '16:00'))->assertRedirect();

        $this->postJson(route('staff.bookings.reschedule', $booking), $this->window('15:00', '16:00'))
            ->assertUnprocessable()->assertJsonValidationErrors('booking');
        $this->assertDatabaseHas('booking_requests', [
            'id' => $booking->id, 'status' => 'confirmed', 'starts_at' => '2032-06-10 02:00:00', 'ends_at' => '2032-06-10 04:00:00',
        ]);
        $this->assertDatabaseMissing('booking_events', ['booking_request_id' => $booking->id, 'action' => 'rescheduled']);
        $this->get($this->availability('10:00', '11:00'))->assertDontSee($this->space->name);

        $this->post(route('staff.bookings.reschedule', $booking), $this->window('11:00', '13:00'))
            ->assertRedirect(route('staff.bookings.show', $booking));
        $this->assertDatabaseHas('booking_events', [
            'booking_request_id' => $booking->id, 'actor_id' => $this->manager->id, 'action' => 'rescheduled',
            'previous_starts_at' => '2032-06-10 02:00:00', 'starts_at' => '2032-06-10 03:00:00',
        ]);
        $this->get(route('staff.bookings.show', $booking))->assertOk()->assertSee('Previous window')->assertSee('Save new times');
        $this->get($this->availability('10:00', '11:00'))->assertSee($this->space->name);
        $this->get($this->availability('11:00', '12:00'))->assertDontSee($this->space->name);

        $this->post(route('staff.bookings.cancel', $booking), ['confirm' => '1'])->assertRedirect(route('staff.bookings.show', $booking));
        $this->assertSame(BookingRequest::CANCELLED, $booking->fresh()->status);
        $this->assertDatabaseHas('booking_events', ['booking_request_id' => $booking->id, 'action' => 'cancelled']);
        $this->get($this->availability('11:00', '12:00'))->assertSee($this->space->name);
        $this->actingAs($this->guestUser)->get(route('my-bookings.index'))->assertOk()->assertSee('Cancelled');
    }

    public function test_guest_cannot_access_staff_actions_or_offline_contact_information(): void
    {
        $booking = $this->websiteRequest();
        $this->actingAs($this->manager)->post(route('staff.bookings.offline.store'), $this->offline('13:00', '14:00'))->assertRedirect();
        $offline = BookingRequest::where('source', 'messenger')->sole();

        $this->actingAs($this->guestUser);
        foreach (['confirm', 'decline', 'cancel', 'reschedule'] as $action) {
            $this->post(route('staff.bookings.'.$action, $booking))->assertForbidden();
        }
        $this->get(route('staff.bookings.offline.create'))->assertForbidden();
        $this->post(route('staff.bookings.offline.store'), $this->offline('15:00', '16:00'))->assertForbidden();
        $this->get(route('staff.bookings.show', $offline))->assertForbidden();
        $this->get(route('my-bookings.show', $offline))->assertNotFound();
        $this->assertDatabaseCount('booking_events', 1);
        $this->assertSame(BookingRequest::PENDING, $booking->fresh()->status);
    }

    public function test_staff_actions_validate_inputs_and_reject_invalid_status_changes(): void
    {
        $pending = $this->websiteRequest();
        $this->actingAs($this->manager)->postJson(route('staff.bookings.cancel', $pending), ['confirm' => '1'])->assertUnprocessable();
        $this->postJson(route('staff.bookings.offline.store'), array_replace($this->offline('10:00', '12:00'), [
            'party_size' => 7, 'source' => 'website', 'offline_guest_contact' => '',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['source', 'offline_guest_contact']);
        $this->postJson(route('staff.bookings.offline.store'), array_replace($this->offline('10:00', '12:00'), ['party_size' => 7]))
            ->assertUnprocessable()->assertJsonValidationErrors('party_size');
        $this->post(route('staff.bookings.confirm', $pending))->assertRedirect();
        $this->postJson(route('staff.bookings.confirm', $pending))->assertUnprocessable();
        $this->postJson(route('staff.bookings.reschedule', $pending), $this->window('11:00', '12:00') + ['bookable_space_id' => 42])
            ->assertUnprocessable()->assertJsonValidationErrors('bookable_space_id');
        $this->assertDatabaseCount('booking_events', 1);
    }

    public function test_messenger_mode_pauses_only_new_guest_requests_and_can_be_reversed(): void
    {
        $pending = $this->websiteRequest();
        $chat = 'https://m.me/example-resort';
        config(['resort.public_booking_mode' => 'messenger', 'resort.messenger_url' => null]);
        $this->get(route('availability'))->assertOk();
        config(['resort.messenger_url' => $chat]);

        $contact = route('contact').'#contact-reservations';
        $this->get($this->availability('14:00', '16:00'))->assertRedirect($contact);
        $this->post(route('booking-requests.store'), $this->window('14:00', '16:00') + [
            'bookable_space_id' => $this->space->id, 'party_size' => 2, 'idempotency_key' => (string) Str::uuid(),
        ])->assertRedirect($contact);
        $this->assertDatabaseCount('booking_requests', 1);
        $this->get(route('my-bookings.show', $pending))->assertOk()->assertSee('Pending');
        $this->get(route('contact'))->assertOk()->assertSee('Message us with your preferred dates')->assertSee($chat)->assertDontSee('Browse availability');
        $this->actingAs($this->manager)->get(route('staff.bookings.index'))->assertOk()->assertSee($this->space->name);
        $this->post(route('staff.bookings.offline.store'), $this->offline('14:00', '16:00'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('booking_requests', ['source' => 'messenger', 'status' => 'confirmed']);
        $this->get(route('staff.schedule', ['date' => '2032-06-10']))->assertOk();
        $this->get(route('staff.blocks.index'))->assertOk();

        config(['resort.public_booking_mode' => 'website']);
        $this->get(route('contact'))->assertOk()->assertSee('Browse availability')->assertDontSee($chat);
        $this->get(route('availability'))->assertOk();
        $this->assertSame(BookingRequest::PENDING, $this->websiteRequest('16:00', '18:00')->status);
    }

    private function websiteRequest(string $start = '10:00', string $end = '12:00'): BookingRequest
    {
        $key = (string) Str::uuid();
        $this->actingAs($this->guestUser)->post(route('booking-requests.store'), $this->window($start, $end) + [
            'bookable_space_id' => $this->space->id,
            'party_size' => 3,
            'idempotency_key' => $key,
        ])->assertRedirect();

        return BookingRequest::where('idempotency_key', $key)->sole();
    }

    private function offline(string $start, string $end): array
    {
        return $this->window($start, $end) + [
            'offline_guest_name' => 'Guest without a website account',
            'offline_guest_contact' => 'guest@example.test',
            'source' => 'messenger',
            'bookable_space_id' => $this->space->id,
            'party_size' => 3,
        ];
    }

    private function availability(string $start, string $end): string
    {
        return route('availability', $this->window($start, $end));
    }

    private function window(string $start, string $end): array
    {
        return ['starts_at' => '2032-06-10T'.$start, 'ends_at' => '2032-06-10T'.$end];
    }
}

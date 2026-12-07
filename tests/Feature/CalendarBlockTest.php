<?php

namespace Tests\Feature;

use App\Models\BookableSpace;
use App\Models\BookingRequest;
use App\Models\CalendarBlock;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CalendarBlockTest extends TestCase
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

    public function test_staff_can_block_and_release_with_history_and_private_details(): void
    {
        $pending = $this->websiteRequest();
        $owner = User::factory()->create(['role' => User::OWNER, 'name' => 'Block Releasing Staff']);
        $this->actingAs($this->manager)->get(route('staff.bookings.index'))->assertOk()->assertSee('Block time');
        $this->get(route('staff.blocks.index'))->assertOk()->assertSee('Maintenance')->assertSee('Private Use');
        $this->post(route('staff.blocks.store'), $this->block('10:00', '12:00'))
            ->assertRedirect(route('staff.blocks.index'));

        $block = CalendarBlock::sole();
        $this->assertDatabaseHas('calendar_blocks', [
            'id' => $block->id, 'created_by' => $this->manager->id,
            'created_at' => '2032-06-01 00:00:00',
            'starts_at' => '2032-06-10 02:00:00', 'ends_at' => '2032-06-10 04:00:00',
        ]);
        $this->assertSame(BookingRequest::PENDING, $pending->fresh()->status);
        $this->get(route('staff.blocks.index'))->assertSee('Private Use')->assertSee('Sensitive test note');

        auth()->logout();
        $this->get(route('availability'))->assertOk()->assertSee('Cottage A · Unavailable')
            ->assertSee('Jun 10, 2032, 10:00 AM')->assertDontSee('Sensitive test note')->assertDontSee('Private Use');
        $this->get($this->availability('10:00', '11:00'))->assertOk()->assertSee('Cottage A · Unavailable')
            ->assertDontSee('Sensitive test note')->assertDontSee('Private Use');
        $this->get($this->availability('12:00', '13:00'))->assertOk()->assertSee('Cottage A')
            ->assertDontSee('Cottage A · Unavailable');

        $this->travelTo(CarbonImmutable::parse('2032-06-01T00:01:00Z'));
        $this->actingAs($owner)->post(route('staff.blocks.release', $block))->assertRedirect(route('staff.blocks.index'));
        $this->actingAs($this->manager)->post(route('staff.blocks.release', $block))->assertRedirect(route('staff.blocks.index'));
        $this->assertDatabaseHas('calendar_blocks', [
            'id' => $block->id, 'released_by' => $owner->id, 'released_at' => '2032-06-01 00:01:00',
        ]);
        $this->get(route('staff.blocks.index'))->assertDontSee('Sensitive test note');
        $this->get(route('staff.blocks.index', ['view' => 'history']))->assertSee('Block Releasing Staff')->assertSee('Sensitive test note');
        $this->get($this->availability('10:00', '11:00'))->assertOk()->assertSee('Cottage A')
            ->assertDontSee('Cottage A · Unavailable');
        $this->post(route('staff.bookings.confirm', $pending))->assertRedirect(route('staff.bookings.show', $pending));
    }

    public function test_block_conflicts_with_a_confirmed_booking_and_neighbouring_blocks(): void
    {
        $booking = $this->websiteRequest();
        $this->actingAs($this->manager)->post(route('staff.bookings.confirm', $booking))->assertRedirect();
        $this->postJson(route('staff.blocks.store'), $this->block('11:00', '13:00'))
            ->assertUnprocessable()->assertJsonValidationErrors('booking');
        $this->assertDatabaseCount('calendar_blocks', 0);

        $this->post(route('staff.blocks.store'), $this->block('12:00', '14:00'))->assertRedirect();
        $this->postJson(route('staff.blocks.store'), $this->block('13:00', '15:00'))
            ->assertUnprocessable()->assertJsonValidationErrors('booking');
        $this->post(route('staff.blocks.store'), $this->block('14:00', '15:00'))->assertRedirect();
        $this->assertDatabaseCount('calendar_blocks', 2);
        $this->get($this->availability('11:00', '13:00'))->assertOk()->assertSee('Cottage A · Unavailable');
    }

    public function test_block_prevents_confirmation_offline_booking_and_reschedule(): void
    {
        $confirmed = $this->websiteRequest();
        $pending = $this->websiteRequest('14:00', '16:00');
        $this->actingAs($this->manager)->post(route('staff.bookings.confirm', $confirmed))->assertRedirect();
        $this->post(route('staff.blocks.store'), $this->block('14:00', '16:00'))->assertRedirect();

        $this->from(route('staff.bookings.index'))->post(route('staff.bookings.confirm', $pending))
            ->assertRedirect(route('staff.bookings.index'))->assertSessionHasErrors('booking');
        $this->get(route('staff.bookings.index'))->assertOk()->assertSee('active calendar block');
        $this->assertSame(BookingRequest::PENDING, $pending->fresh()->status);
        $this->assertDatabaseMissing('booking_events', ['booking_request_id' => $pending->id]);
        $this->postJson(route('staff.bookings.offline.store'), $this->window('15:00', '16:00') + [
            'bookable_space_id' => $this->space->id, 'party_size' => 3,
            'offline_guest_name' => 'Offline Guest', 'offline_guest_contact' => 'test@example.test', 'source' => 'phone',
        ])->assertUnprocessable()->assertJsonValidationErrors('booking');
        $this->assertDatabaseCount('booking_requests', 2);

        $this->postJson(route('staff.bookings.reschedule', $confirmed), $this->window('14:00', '15:00'))
            ->assertUnprocessable()->assertJsonValidationErrors('booking');
        $this->assertDatabaseHas('booking_requests', [
            'id' => $confirmed->id, 'status' => 'confirmed',
            'starts_at' => '2032-06-10 02:00:00', 'ends_at' => '2032-06-10 04:00:00',
        ]);
        $this->assertDatabaseMissing('booking_events', ['booking_request_id' => $confirmed->id, 'action' => 'rescheduled']);
    }

    public function test_guest_cannot_create_release_or_view_staff_blocks(): void
    {
        $this->actingAs($this->manager)->post(route('staff.blocks.store'), $this->block('10:00', '12:00'))->assertRedirect();
        $block = CalendarBlock::sole();
        $this->actingAs($this->guestUser)->get(route('staff.blocks.index'))->assertForbidden();
        $this->post(route('staff.blocks.store'), $this->block('12:00', '14:00'))->assertForbidden();
        $this->post(route('staff.blocks.release', $block))->assertForbidden();
        $this->assertDatabaseCount('calendar_blocks', 1);
        $this->assertNull($block->fresh()->released_at);
        $this->get($this->availability('10:00', '11:00'))->assertOk()->assertDontSee('Send booking request');
    }

    public function test_staff_block_form_validates_window_reason_and_active_space(): void
    {
        $this->actingAs($this->manager);
        $this->postJson(route('staff.blocks.store'), array_replace($this->block('10:00', '12:00'), ['reason' => 'unknown']))
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->postJson(route('staff.blocks.store'), $this->block('12:00', '10:00'))
            ->assertUnprocessable()->assertJsonValidationErrors('ends_at');
        $this->space->forceFill(['is_active' => false])->save();
        $this->postJson(route('staff.blocks.store'), $this->block('10:00', '12:00'))
            ->assertUnprocessable()->assertJsonValidationErrors('bookable_space_id');
        $this->assertDatabaseCount('calendar_blocks', 0);
    }

    private function websiteRequest(string $start = '10:00', string $end = '12:00'): BookingRequest
    {
        $key = (string) Str::uuid();
        $this->actingAs($this->guestUser)->post(route('booking-requests.store'), $this->window($start, $end) + [
            'bookable_space_id' => $this->space->id, 'party_size' => 3, 'idempotency_key' => $key,
        ])->assertRedirect();

        return BookingRequest::where('idempotency_key', $key)->sole();
    }

    private function block(string $start, string $end): array
    {
        return $this->window($start, $end) + [
            'bookable_space_id' => $this->space->id, 'reason' => 'private_use', 'staff_note' => 'Sensitive test note',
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

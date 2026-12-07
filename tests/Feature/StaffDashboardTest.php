<?php

namespace Tests\Feature;

use App\Models\BookableSpace;
use App\Models\BookingRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StaffDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_counts_manila_today_and_in_effect_blocks_and_lists_oldest_pending_first(): void
    {
        $this->travelTo(CarbonImmutable::parse('2032-06-09T17:00:00Z'));
        $owner = User::factory()->create(['role' => User::OWNER]);
        $space = BookableSpace::create(['name' => 'Cottage One', 'type' => 'cottage', 'capacity' => 5]);
        $newer = $this->booking($space, 'Newer Guest', 'pending', '2032-06-11 01:00');
        $older = $this->booking($space, 'Older Guest', 'pending', '2032-06-11 02:00');
        $older->forceFill(['created_at' => now()->subDay()])->save();
        $this->booking($space, 'Today Guest', 'confirmed', '2032-06-09 16:30');
        $this->booking($space, 'Yesterday Guest', 'confirmed', '2032-06-09 14:00');
        $space->calendarBlocks()->create([
            'starts_at' => '2032-06-09 17:00:00', 'ends_at' => '2032-06-09 19:00:00',
            'reason' => 'maintenance', 'created_by' => $owner->id, 'created_at' => now()->subDay(),
        ]);
        $space->calendarBlocks()->create([
            'starts_at' => '2032-06-10 00:00:00', 'ends_at' => '2032-06-10 03:00:00',
            'reason' => 'private_use', 'created_by' => $owner->id, 'created_at' => now()->subDay(),
        ]);

        $this->actingAs($owner)->get(route('staff.overview'))->assertOk()
            ->assertViewHas('today', fn ($date) => $date->toDateString() === '2032-06-10')
            ->assertViewHas('pendingCount', 2)->assertViewHas('confirmedCount', 1)->assertViewHas('blockCount', 1)
            ->assertViewHas('pending', fn ($list) => $list->modelKeys() === [$older->id, $newer->id])
            ->assertSee('Today Guest')->assertDontSee('Yesterday Guest');
        $this->get(route('staff.blocks.index', ['view' => 'now']))->assertOk()
            ->assertViewHas('blocks', fn ($list) => count($list->items()) === 1);
        $this->actingAs(User::factory()->create())->get(route('staff.overview'))->assertForbidden();
    }

    public function test_booking_filters_compose_and_manager_cannot_open_staff_access(): void
    {
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $space = BookableSpace::create(['name' => 'Hall A', 'type' => 'event venue', 'capacity' => 20]);
        $other = BookableSpace::create(['name' => 'Hall B', 'type' => 'event venue', 'capacity' => 20]);
        $wanted = $this->booking($space, 'Mila Garcia', 'confirmed', '2032-06-09 16:00');
        $this->booking($space, 'Mila Tomorrow', 'confirmed', '2032-06-10 16:00');
        $this->booking($other, 'Mila Other Hall', 'confirmed', '2032-06-09 16:00');
        $this->booking($space, 'Mila Pending', 'pending', '2032-06-09 16:00');
        $offline = $this->booking($space, 'Unused guest', 'pending', '2032-06-10 01:00');
        $offline->forceFill(['guest_id' => null, 'source' => 'phone', 'offline_guest_name' => 'Offline Visitor'])->save();

        $this->actingAs($manager)->get(route('staff.bookings.index', [
            'status' => 'confirmed', 'q' => 'mila', 'space' => $space->id, 'date' => '2032-06-10',
        ]))->assertOk()
            ->assertViewHas('statusCounts', ['pending' => 1, 'confirmed' => 1, 'declined' => 0, 'cancelled' => 0])
            ->assertSee('Mila Garcia')->assertDontSee('Mila Tomorrow')
            ->assertDontSee('Mila Other Hall')->assertDontSee('Mila Pending')->assertDontSee('Staff access');
        $numberFilter = ['status' => 'confirmed', 'q' => '#'.$wanted->id];
        $this->get(route('staff.bookings.index', $numberFilter))->assertOk()
            ->assertViewHas('statusCounts', ['pending' => 0, 'confirmed' => 1, 'declined' => 0, 'cancelled' => 0])
            ->assertSee('Mila Garcia')->assertDontSee('Mila Other Hall');
        $this->get(route('staff.bookings.index', ['q' => 'Offline Visitor']))->assertOk()
            ->assertViewHas('statusCounts', ['pending' => 1, 'confirmed' => 0, 'declined' => 0, 'cancelled' => 0])
            ->assertSee('Offline Visitor');
        $this->get(route('staff.access'))->assertForbidden();
    }

    public function test_booking_tab_totals_span_pages_and_update_after_confirmation(): void
    {
        $this->travelTo(CarbonImmutable::parse('2032-06-09T00:00:00Z'));
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $space = BookableSpace::create(['name' => 'Cottage One', 'type' => 'cottage', 'capacity' => 5]);
        $first = $this->booking($space, 'Group first', 'pending', '2032-06-10 01:00');
        for ($index = 2; $index <= 16; $index++) {
            $this->booking($space, 'Group '.$index, 'pending', '2032-06-10 02:00');
        }
        $this->booking($space, 'Group confirmed', 'confirmed', '2032-06-10 04:00');
        $this->booking($space, 'Group declined', 'declined', '2032-06-10 04:00');
        $this->booking($space, 'Group cancelled', 'cancelled', '2032-06-10 04:00');

        $filters = ['q' => 'Group', 'space' => $space->id, 'date' => '2032-06-10'];
        $before = ['pending' => 16, 'confirmed' => 1, 'declined' => 1, 'cancelled' => 1];
        $list = route('staff.bookings.index', $filters);
        $this->actingAs($manager)->get($list)->assertOk()
            ->assertViewHas('statusCounts', $before)
            ->assertViewHas('bookings', fn ($page) => $page->count() === 15 && $page->hasMorePages())
            ->assertDontSee('Group 16')
            ->assertSee('<span class="staff-tab-count">16</span>', false);
        $this->get(route('staff.bookings.index', $filters + ['page' => 2]))->assertOk()
            ->assertViewHas('statusCounts', $before)->assertSee('Group 16')->assertDontSee('Group first');
        $this->get(route('staff.bookings.index', $filters + ['status' => 'declined']))->assertOk()
            ->assertViewHas('statusCounts', $before)->assertSee('Group declined')->assertDontSee('Group cancelled');

        $this->post(route('staff.bookings.confirm', $first))->assertRedirect(route('staff.bookings.show', $first));
        $this->get($list)->assertOk()
            ->assertViewHas('statusCounts', ['pending' => 15, 'confirmed' => 2, 'declined' => 1, 'cancelled' => 1])
            ->assertDontSee('Group first');
    }

    public function test_decline_and_cancel_require_confirmation(): void
    {
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $space = BookableSpace::create(['name' => 'Cottage One', 'type' => 'cottage', 'capacity' => 5]);
        foreach (['cancel' => 'confirmed', 'decline' => 'pending'] as $action => $status) {
            $booking = $this->booking($space, 'Test Guest', $status, '2032-06-10 01:00');
            $this->actingAs($manager)->get(route('staff.bookings.review-action', [$booking, $action]))
                ->assertOk()->assertSee('Keep booking');
            $this->postJson(route('staff.bookings.'.$action, $booking))->assertUnprocessable()->assertJsonValidationErrors('confirm');
            $this->assertSame($status, $booking->fresh()->status);
            $this->post(route('staff.bookings.'.$action, $booking), ['confirm' => '1'])
                ->assertRedirect(route('staff.bookings.show', $booking));
        }
    }

    private function booking(BookableSpace $space, string $guest, string $status, string $start): BookingRequest
    {
        $startsAt = CarbonImmutable::parse($start, 'UTC');

        return $space->bookingRequests()->create([
            'guest_id' => User::factory()->create(['name' => $guest])->id,
            'status' => $status,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addHour(),
            'party_size' => 2,
            'idempotency_key' => (string) Str::uuid(),
        ]);
    }
}

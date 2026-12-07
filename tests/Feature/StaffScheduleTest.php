<?php

namespace Tests\Feature;

use App\Models\BookableSpace;
use App\Models\BookingRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StaffScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_requires_staff_and_defaults_to_today_in_manila(): void
    {
        $this->travelTo(CarbonImmutable::parse('2032-06-09T17:00:00Z'));
        $schedule = route('staff.schedule');
        $today = route('staff.schedule', ['date' => '2032-06-10']);

        $this->get($schedule)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($schedule)->assertForbidden();

        foreach ([User::OWNER, User::MANAGER] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get($schedule)->assertRedirect($today);
            $this->get($today)->assertOk()->assertSee('Thursday, June 10, 2032')
                ->assertSee(route('staff.schedule', ['date' => '2032-06-09']))
                ->assertSee(route('staff.schedule', ['date' => '2032-06-11']))
                ->assertSee(route('staff.bookings.offline.create'))
                ->assertSee(route('staff.blocks.index'));
            $this->get(route('staff.schedule', ['date' => '2032-02-30']))
                ->assertRedirect($today)->assertSessionHasErrors('date');
        }
    }

    public function test_schedule_groups_and_sorts_overlapping_entries_at_manila_day_boundaries(): void
    {
        $this->travelTo(CarbonImmutable::parse('2032-06-09T17:00:00Z'));
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $space = BookableSpace::create(['name' => 'Cottage', 'type' => 'cottage', 'capacity' => 5]);
        BookableSpace::create(['name' => 'Open room', 'type' => 'room', 'capacity' => 2]);
        $inactive = BookableSpace::create(['name' => 'Inactive room', 'type' => 'room', 'capacity' => 2]);
        $inactive->forceFill(['is_active' => false])->save();

        $later = $this->booking($space, '2032-06-10 03:00', '2032-06-10 04:00');
        $overnight = $this->booking($space, '2032-06-09 15:00', '2032-06-09 18:00');
        $prior = $this->booking($space, '2032-06-09 14:00', '2032-06-09 16:00');
        $next = $this->booking($space, '2032-06-10 16:00', '2032-06-10 17:00');
        $pending = $this->booking($space, '2032-06-10 07:00', '2032-06-10 08:00', BookingRequest::PENDING);
        $block = $space->calendarBlocks()->create([
            'starts_at' => '2032-06-10 01:00', 'ends_at' => '2032-06-10 02:00',
            'reason' => 'maintenance', 'created_by' => $manager->id, 'created_at' => now(),
        ]);
        $released = $space->calendarBlocks()->create([
            'starts_at' => '2032-06-10 05:00', 'ends_at' => '2032-06-10 06:00',
            'reason' => 'maintenance', 'created_by' => $manager->id, 'created_at' => now(),
        ]);
        $released->forceFill(['released_at' => now(), 'released_by' => $manager->id])->save();

        $blockLink = route('staff.blocks.index', ['block' => $block->id]);
        $this->actingAs($manager)->get(route('staff.schedule', ['date' => '2032-06-10']))
            ->assertOk()->assertSee('Open room')->assertSee('No reservations or blocks')
            ->assertDontSee('Inactive room')
            ->assertSeeInOrder(['Reservation #'.$overnight->id, 'Calendar block #'.$block->id, 'Reservation #'.$later->id])
            ->assertSee('Jun 9, 11:00 PM')->assertSee('Jun 10, 2:00 AM')
            ->assertSee(route('staff.bookings.show', $overnight))->assertSee($blockLink)
            ->assertDontSee('Reservation #'.$prior->id)->assertDontSee('Reservation #'.$next->id)
            ->assertDontSee('Reservation #'.$pending->id)->assertDontSee('Calendar block #'.$released->id);

        $this->get($blockLink)->assertOk()->assertSee('Calendar block #'.$block->id)
            ->assertSee('Release block')->assertDontSee('#'.$released->id.' · Cottage');
        $this->travelTo(CarbonImmutable::parse('2032-06-10T05:00:00Z'));
        $this->get($blockLink)->assertOk()->assertSee('Ended')->assertDontSee('Release block');
    }

    private function booking(BookableSpace $space, string $start, string $end, string $status = BookingRequest::CONFIRMED): BookingRequest
    {
        return $space->bookingRequests()->create([
            'guest_id' => User::factory()->create()->id,
            'status' => $status,
            'starts_at' => $start,
            'ends_at' => $end,
            'party_size' => 2,
            'idempotency_key' => (string) Str::uuid(),
        ]);
    }
}

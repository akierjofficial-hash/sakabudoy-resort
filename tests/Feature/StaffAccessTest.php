<?php

namespace Tests\Feature;

use App\Models\BookableSpace;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_owner_can_change_roles_and_revoke_targets_only_managers(): void
    {
        $owner = User::factory()->create(['role' => User::OWNER]);
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $guest = User::factory()->create(['google_id' => 'verified-test-guest']);

        $this->actingAs($manager)->get(route('staff.access'))->assertForbidden();
        $this->post(route('staff.managers.store'), ['email' => $guest->email])->assertForbidden();
        $this->post(route('staff.managers.revoke', $manager))->assertForbidden();
        $this->actingAs($guest)->post(route('staff.managers.revoke', $manager))->assertForbidden();
        $this->assertSame(User::MANAGER, $manager->fresh()->role);
        $this->assertSame(User::GUEST, $guest->fresh()->role);

        $this->actingAs($owner)->get(route('staff.access'))->assertOk()
            ->assertSee($manager->email)->assertDontSee($guest->email);
        $this->postJson(route('staff.managers.revoke', $owner))->assertUnprocessable()->assertJsonValidationErrors('manager');
        $this->postJson(route('staff.managers.revoke', $guest))->assertUnprocessable()->assertJsonValidationErrors('manager');
        $this->assertSame(User::OWNER, $owner->fresh()->role);
    }

    public function test_revocation_keeps_account_and_activity_and_denies_staff_access_with_the_same_session_identity(): void
    {
        $owner = User::factory()->create(['role' => User::OWNER]);
        $manager = User::factory()->create(['role' => User::MANAGER, 'google_id' => 'verified-test-manager']);
        $space = BookableSpace::create(['name' => 'Cottage', 'type' => 'cottage', 'capacity' => 4]);
        $block = $space->calendarBlocks()->create([
            'starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2),
            'reason' => 'maintenance', 'created_by' => $manager->id, 'created_at' => now(),
        ]);
        $bookingStart = now(\App\Support\BookingWindow::TIMEZONE)->addDays(3)->startOfDay();
        $this->actingAs($manager)->post(route('staff.bookings.offline.store'), [
            'bookable_space_id' => $space->id, 'party_size' => 2,
            'starts_at' => $bookingStart->format('Y-m-d\TH:i'),
            'ends_at' => $bookingStart->copy()->addHour()->format('Y-m-d\TH:i'),
            'source' => 'phone', 'offline_guest_name' => 'Test Guest', 'offline_guest_contact' => 'guest@example.test',
        ])->assertRedirect();
        $booking = $space->bookingRequests()->sole();

        $sessionKey = auth()->guard()->getName();
        app('auth')->forgetGuards();
        $this->withSession([$sessionKey => $manager->id])->get(route('staff.spaces.index'))->assertOk();

        $this->actingAs($owner)->post(route('staff.managers.revoke', $manager))
            ->assertRedirect(route('staff.access'))->assertSessionHas('status', 'Manager access revoked.');
        $this->get(route('staff.access'))->assertOk()->assertDontSee($manager->email);
        $this->assertDatabaseHas('users', ['id' => $manager->id, 'role' => User::GUEST, 'google_id' => $manager->google_id]);
        $this->assertDatabaseHas('calendar_blocks', ['id' => $block->id, 'created_by' => $manager->id]);
        $this->assertDatabaseHas('booking_events', ['booking_request_id' => $booking->id, 'actor_id' => $manager->id, 'action' => 'offline_created']);

        // A new request resolves the same signed-in account ID through the session guard again.
        app('auth')->forgetGuards();
        $this->withSession([$sessionKey => $manager->id])->get(route('staff.spaces.index'))->assertForbidden();
        $this->post(route('staff.spaces.deactivate', $space))->assertForbidden();
        $this->get(route('staff.bookings.index'))->assertForbidden();
        $this->get(route('staff.access'))->assertForbidden();
        $this->get(route('my-bookings.index'))->assertOk();
        $this->assertAuthenticatedAs($manager);
        $this->assertTrue($space->fresh()->is_active);
    }
}

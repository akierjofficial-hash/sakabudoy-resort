<?php

namespace Tests\Feature;

use App\Models\BookableSpace;
use App\Models\BookingRequest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class BookingMilestoneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2031-06-01 00:00:00', 'UTC'));
    }

    public function test_anonymous_visitors_can_browse_but_cannot_submit_or_read_private_pages(): void
    {
        config(['services.google.client_id' => null]);
        $space = $this->space();

        $this->get(route('availability'))->assertOk()->assertSee($space->name);
        $this->get(route('login'))->assertOk()->assertSee('Google sign-in is currently unavailable.');
        $this->post(route('booking-requests.store'), $this->payload($space))->assertRedirect(route('login'));
        $this->get(route('my-bookings.index'))->assertRedirect(route('login'));
        $this->get(route('staff.bookings.index'))->assertRedirect(route('login'));
        $this->assertDatabaseCount('booking_requests', 0);
    }

    public function test_guest_submission_is_pending_private_and_idempotent(): void
    {
        $guest = User::factory()->create();
        $other = User::factory()->create();
        $space = $this->space();
        $data = $this->payload($space);

        $this->actingAs($guest)->post(route('booking-requests.store'), $data + [
            'guest_id' => $other->id,
            'status' => 'confirmed',
            'role' => 'owner',
        ])->assertRedirect();

        $booking = BookingRequest::sole();
        $url = route('my-bookings.show', $booking);
        $this->assertDatabaseHas('booking_requests', [
            'guest_id' => $guest->id,
            'status' => 'pending',
            'starts_at' => '2031-06-10 07:00:00',
            'ends_at' => '2031-06-10 10:00:00',
        ]);
        $this->get($url)->assertOk()->assertSee('pending review')->assertSee('Jun 10, 2031, 3:00 PM');
        $this->get(route('my-bookings.index'))->assertOk()->assertSee($space->name);
        $this->get(route('availability', ['starts_at' => $data['starts_at'], 'ends_at' => $data['ends_at']]))
            ->assertOk()->assertSee($space->name)->assertSee('Send booking request');
        $this->travelTo(CarbonImmutable::parse('2031-06-11', 'UTC'));
        $this->post(route('booking-requests.store'), ['idempotency_key' => $data['idempotency_key']])
            ->assertRedirect($url);
        $this->assertDatabaseCount('booking_requests', 1);

        $this->actingAs($other)->get($url)->assertNotFound();
        $this->get(route('my-bookings.index'))->assertOk()->assertDontSee($space->name);
    }

    public function test_database_rejects_duplicate_keys_for_the_same_guest(): void
    {
        $guest = User::factory()->create();
        $space = $this->space();
        $data = $this->payload($space);
        $this->actingAs($guest)->post(route('booking-requests.store'), $data)->assertRedirect();
        $copy = BookingRequest::sole()->replicate();

        $this->expectException(UniqueConstraintViolationException::class);
        $copy->save();
    }

    public function test_the_server_validates_manila_times_party_capacity_and_active_space(): void
    {
        $this->travelTo(CarbonImmutable::parse('2031-06-10 07:01:00', 'UTC'));
        $this->actingAs(User::factory()->create());
        $space = $this->space();
        $data = $this->payload($space);

        $this->postJson(route('booking-requests.store'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('starts_at');
        $data['starts_at'] = '2031-06-11T15:00';
        $this->postJson(route('booking-requests.store'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('ends_at');
        $data['ends_at'] = '2031-06-11T18:00';
        $this->postJson(route('booking-requests.store'), array_replace($data, ['party_size' => 5]))
            ->assertUnprocessable()->assertJsonValidationErrors('party_size');
        $space->is_active = false;
        $space->save();
        $this->postJson(route('booking-requests.store'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('bookable_space_id');
        $this->assertDatabaseCount('booking_requests', 0);
    }

    public function test_only_staff_can_review_and_only_the_owner_can_grant_manager_access(): void
    {
        $guest = User::factory()->create();
        $owner = User::factory()->create(['role' => User::OWNER]);
        $manager = User::factory()->create(['role' => User::MANAGER]);
        $candidate = User::factory()->create(['google_id' => 'google-staff-candidate']);
        $space = $this->space();

        $this->actingAs($guest)->post(route('booking-requests.store'), $this->payload($space))->assertRedirect();
        $this->get(route('staff.bookings.index'))->assertForbidden();
        $this->post(route('staff.managers.store'), ['email' => $guest->email, 'role' => 'owner'])->assertForbidden();
        $this->assertSame(User::GUEST, $guest->fresh()->role);

        $this->actingAs($manager)->get(route('staff.bookings.index'))->assertOk()->assertSee($guest->email)
            ->assertDontSee('Grant Manager access');
        $this->post(route('staff.managers.store'), ['email' => $candidate->email])->assertForbidden();

        $this->actingAs($owner)->get(route('staff.access'))->assertOk()->assertSee('Grant Manager access');
        $this->post(route('staff.managers.store'), ['email' => $candidate->email, 'role' => 'owner'])
            ->assertRedirect(route('staff.access'));
        $this->assertSame(User::MANAGER, $candidate->fresh()->role);
        $this->actingAs($candidate->fresh())->get(route('staff.bookings.index'))->assertOk()->assertSee($space->name);
    }

    public function test_google_signup_defaults_to_guest_and_owner_bootstrap_only_succeeds_once(): void
    {
        $this->configureGoogle();
        Socialite::fake('google', $this->googleProfile('google-owner'));
        $this->get(route('google.callback', ['role' => 'owner']))->assertRedirect(route('my-bookings.index'));
        $guest = User::sole();
        $this->assertAuthenticatedAs($guest);
        $this->assertSame(User::GUEST, $guest->role);
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        $this->artisan('resort:bootstrap-owner', ['email' => $guest->email])->assertSuccessful();
        $this->assertSame(User::OWNER, $guest->fresh()->role);
        $second = User::factory()->create(['google_id' => 'google-other']);
        $this->artisan('resort:bootstrap-owner', ['email' => $second->email])->assertFailed();
        $this->assertSame(User::GUEST, $second->fresh()->role);

        $this->get(route('google.callback'))->assertRedirect(route('staff.bookings.index'));
        $this->assertAuthenticatedAs($guest->fresh());
    }

    public function test_google_requires_a_verified_email_and_does_not_link_by_email(): void
    {
        $this->configureGoogle();
        Socialite::fake('google', $this->googleProfile('google-unverified', false));
        $this->get(route('google.callback'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);

        User::factory()->create(['email' => 'owner@example.test', 'role' => User::OWNER]);
        Socialite::fake('google', $this->googleProfile('google-other'));
        $this->get(route('google.callback'))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_google_redirect_uses_state_and_pkce_and_rejects_an_invalid_state(): void
    {
        $this->configureGoogle();
        $response = $this->get(route('google.redirect'))->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $parameters);
        $this->assertNotEmpty($parameters['state']);
        $this->assertSame('S256', $parameters['code_challenge_method']);
        $this->get(route('google.callback', ['state' => 'invalid', 'code' => 'unused']))
            ->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->assertGuest();
    }

    private function configureGoogle(): void
    {
        config([
            'services.google.client_id' => 'test-id',
            'services.google.client_secret' => 'test-secret',
            'services.google.redirect' => 'http://127.0.0.1:8000/auth/google/callback',
        ]);
    }

    private function googleProfile(string $subject, bool $verified = true): GoogleUser
    {
        return (new GoogleUser)->map(['id' => $subject, 'name' => 'Test Guest', 'email' => 'owner@example.test'])
            ->setRaw(['email_verified' => $verified]);
    }

    private function space(): BookableSpace
    {
        return BookableSpace::create(['name' => 'Test Cottage', 'type' => 'cottage', 'capacity' => 4]);
    }

    private function payload(BookableSpace $space): array
    {
        return [
            'bookable_space_id' => $space->id,
            'starts_at' => '2031-06-10T15:00',
            'ends_at' => '2031-06-10T18:00',
            'party_size' => 3,
            'idempotency_key' => (string) Str::uuid(),
        ];
    }
}

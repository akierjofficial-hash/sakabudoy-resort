<?php

namespace Tests\Feature;

use App\Mail\BookingConfirmed;
use App\Models\BookableSpace;
use App\Models\BookingRequest;
use App\Models\User;
use App\Support\ReservationWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Mockery;
use Illuminate\Mail\Transport\ArrayTransport;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\TransportInterface;
use Tests\TestCase;

class BookingConfirmationMailTest extends TestCase
{
    private BookableSpace $space;

    private User $guest;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        // Use a fresh connection without the test suite's wrapping transaction.
        config([
            'database.default' => 'booking_mail_test',
            'database.connections.booking_mail_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'foreign_key_constraints' => true],
            'queue.connections.database.connection' => 'booking_mail_test',
            'queue.failed.database' => 'booking_mail_test',
            'mail.default' => 'array',
        ]);
        $this->artisan('migrate')->assertSuccessful();
        $this->travelTo(CarbonImmutable::parse('2032-06-01T00:00:00Z'));
        $this->space = BookableSpace::create(['name' => 'Garden Cottage', 'type' => 'cottage', 'capacity' => 4]);
        $this->guest = User::factory()->create();
        $this->manager = User::factory()->create(['role' => User::MANAGER]);
    }

    public function test_only_a_successful_online_confirmation_queues_a_guest_email(): void
    {
        Mail::fake();
        $booking = $this->pending();
        $conflict = $this->pending();
        $this->actingAs($this->manager)->post(route('staff.bookings.confirm', $booking))
            ->assertRedirect(route('staff.bookings.show', $booking));

        foreach ([$booking, $conflict] as $request) {
            $this->postJson(route('staff.bookings.confirm', $request))
                ->assertUnprocessable()->assertJsonValidationErrors('booking');
        }

        $this->post(route('staff.bookings.offline.store'), [
            'bookable_space_id' => $this->space->id,
            'party_size' => 2,
            'starts_at' => '2032-06-10T12:00',
            'ends_at' => '2032-06-10T13:00',
            'source' => 'phone',
            'offline_guest_name' => 'Offline guest',
            'offline_guest_contact' => 'offline@example.test',
        ])->assertRedirect();

        Mail::assertNothingSent();
        Mail::assertQueuedCount(1);
        Mail::assertQueued(BookingConfirmed::class, function (BookingConfirmed $mail) use ($booking): bool {
            $mail->assertTo($this->guest->email)
                ->assertHasSubject("SakaBudoy booking #{$booking->id} confirmed")
                ->assertSeeInText('Garden Cottage')
                ->assertSeeInText('June 10, 2032, 10:00 AM (Philippine time)')
                ->assertSeeInText('June 10, 2032, 12:00 PM (Philippine time)')
                ->assertSeeInText(route('my-bookings.index'))
                ->assertDontSeeInText('offline@example.test');

            return $mail->afterCommit && $mail->connection === 'database' && $mail->queue === 'booking-mail';
        });
        $this->assertSame(BookingRequest::PENDING, $conflict->fresh()->status);
    }

    public function test_database_queue_waits_for_the_outer_commit_and_discards_a_rollback(): void
    {
        $booking = $this->pending();
        $workflow = app(ReservationWorkflow::class);

        DB::beginTransaction();
        try {
            $workflow->confirm($booking, $this->manager);
            $this->assertDatabaseCount('jobs', 0);
        } finally {
            DB::rollBack();
        }
        $this->assertSame(BookingRequest::PENDING, $booking->fresh()->status);
        $this->assertDatabaseCount('jobs', 0);

        DB::transaction(function () use ($workflow, $booking): void {
            $workflow->confirm($booking, $this->manager);
            $this->assertDatabaseCount('jobs', 0);
        });
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseHas('jobs', ['queue' => 'booking-mail']);
    }

    public function test_worker_records_delivery_failure_without_reversing_confirmation(): void
    {
        $booking = $this->pending();
        $this->actingAs($this->manager)->post(route('staff.bookings.confirm', $booking))
            ->assertRedirect(route('staff.bookings.show', $booking));

        $transport = Mockery::mock(TransportInterface::class);
        $transport->shouldReceive('send')->once()->andThrow(new TransportException('Simulated mail delivery failure'));
        Mail::mailer('array')->setSymfonyTransport($transport);

        $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'booking-mail', '--once' => true, '--tries' => 1])
            ->assertSuccessful();

        $this->assertSame(BookingRequest::CONFIRMED, $booking->fresh()->status);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 1);
        $failed = DB::table('failed_jobs')->sole();
        $this->assertStringContainsString('Simulated mail delivery failure', $failed->exception);

        $this->artisan('queue:retry', ['id' => [$failed->uuid]])->assertSuccessful();
        $this->assertDatabaseCount('failed_jobs', 0);
        $this->assertDatabaseHas('jobs', ['queue' => 'booking-mail']);

        $catcher = new ArrayTransport;
        Mail::mailer('array')->setSymfonyTransport($catcher);
        $this->artisan('queue:work', ['connection' => 'database', '--queue' => 'booking-mail', '--once' => true, '--tries' => 1])
            ->assertSuccessful();
        $this->assertCount(1, $catcher->messages());
        $this->assertDatabaseCount('jobs', 0);
    }

    private function pending(): BookingRequest
    {
        return $this->space->bookingRequests()->create([
            'guest_id' => $this->guest->id,
            'starts_at' => '2032-06-10 02:00:00',
            'ends_at' => '2032-06-10 04:00:00',
            'party_size' => 2,
            'status' => BookingRequest::PENDING,
            'idempotency_key' => (string) Str::uuid(),
        ]);
    }
}

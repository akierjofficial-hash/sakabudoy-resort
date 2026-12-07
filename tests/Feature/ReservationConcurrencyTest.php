<?php

namespace Tests\Feature;

use App\Models\BookableSpace;
use App\Models\BookingRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ReservationConcurrencyTest extends TestCase
{
    public function test_two_mariadb_connections_cannot_confirm_overlapping_requests(): void
    {
        $this->race('confirm', 'confirm');
    }

    public function test_a_mariadb_block_and_confirmation_cannot_both_take_the_same_window(): void
    {
        $this->race('block', 'confirm');
    }

    public function test_space_deactivation_and_confirmation_cannot_both_succeed(): void
    {
        $this->race('deactivate', 'confirm');
    }

    private function race(string ...$actions): void
    {
        $database = DB::connection();
        if (! in_array($database->getDriverName(), ['mysql', 'mariadb'], true)
            || ! preg_match('/^sakabudoy_booking_test_[a-z0-9_]+$/', $database->getDatabaseName())) {
            $this->markTestSkipped('Run on a migrated, disposable sakabudoy_booking_test_* MariaDB database.');
        }

        $space = BookableSpace::create(['name' => 'Concurrency test '.Str::uuid(), 'type' => 'room', 'capacity' => 4]);
        $guest = User::factory()->create();
        $workers = [];

        $start = now()->addDays(2)->startOfHour();
        foreach ($actions as $index => $action) {
            $actor = User::factory()->create(['role' => $index === 0 ? User::OWNER : User::MANAGER]);
            $booking = BookingRequest::create([
                'bookable_space_id' => $space->id,
                'guest_id' => $guest->id,
                'starts_at' => $start,
                'ends_at' => $start->copy()->addHours(2),
                'party_size' => 2,
                'status' => BookingRequest::PENDING,
                'idempotency_key' => (string) Str::uuid(),
            ]);
            $workers[] = new Process(
                [PHP_BINARY, base_path('tests/Support/schedule-space.php'), $action, (string) $booking->id, (string) $actor->id],
                base_path(),
                ['APP_ENV' => 'testing', 'DB_CONNECTION' => $database->getDriverName(), 'DB_DATABASE' => $database->getDatabaseName()],
                timeout: 20,
            );
        }

        try {
            // Hold the space until both workers are visibly waiting for it in MariaDB.
            DB::beginTransaction();
            try {
                BookableSpace::query()->lockForUpdate()->findOrFail($space->id);
                foreach ($workers as $worker) {
                    $worker->start();
                }
                $this->waitForSpaceLocks($workers);
            } finally {
                DB::rollBack();
            }

            $results = [];
            foreach ($workers as $worker) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput().$worker->getOutput());
                $this->assertSame(1, preg_match('/^result:(confirmed|blocked|deactivated|conflict)\r?$/m', $worker->getOutput(), $match));
                $results[] = $match[1];
            }

            $blocked = in_array('blocked', $results, true);
            $deactivated = in_array('deactivated', $results, true);
            $winner = $blocked ? 'blocked' : ($deactivated ? 'deactivated' : 'confirmed');
            $this->assertEqualsCanonicalizing([$winner, 'conflict'], $results);
            if ($blocked) {
                $this->assertContains('block', $actions);
            }
            if ($deactivated) {
                $this->assertContains('deactivate', $actions);
            }
            $this->assertSame(! $deactivated, $space->fresh()->is_active);
            $this->assertSame($blocked ? 1 : 0, $space->calendarBlocks()->count());
            $confirmed = $winner === 'confirmed' ? 1 : 0;
            $this->assertSame($confirmed, $space->bookingRequests()->where('status', BookingRequest::CONFIRMED)->count());
            $this->assertSame(2 - $confirmed, $space->bookingRequests()->where('status', BookingRequest::PENDING)->count());
            $this->assertSame($confirmed, $space->bookingRequests()->has('events')->count());
        } finally {
            foreach ($workers as $worker) {
                $worker->stop(1);
            }
        }
    }

    private function waitForSpaceLocks(array $workers): void
    {
        $deadline = microtime(true) + 10;
        while (microtime(true) < $deadline) {
            $ids = [];
            foreach ($workers as $worker) {
                $this->assertTrue($worker->isRunning(), $worker->getErrorOutput().$worker->getOutput());
                if (preg_match('/^connection:(\d+)\r?$/m', $worker->getOutput(), $match)) {
                    $ids[] = (int) $match[1];
                }
            }
            if (count(array_unique($ids)) === 2) {
                $locking = collect(DB::select('SHOW FULL PROCESSLIST'))->filter(fn ($row) => in_array((int) $row->Id, $ids, true)
                    && str_contains(strtolower((string) $row->Info), 'bookable_spaces')
                    && str_contains(strtolower((string) $row->Info), 'for update'));
                if ($locking->count() === 2) {
                    return;
                }
            }
            usleep(50_000);
        }

        $this->fail('Both separate connections must be waiting on the MariaDB space lock before it is released.');
    }
}

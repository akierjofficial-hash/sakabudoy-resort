<?php

namespace App\Support;

use App\Mail\BookingConfirmed;
use App\Models\BookableSpace;
use App\Models\BookingRequest;
use App\Models\CalendarBlock;
use App\Models\User;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ReservationWorkflow
{
    public function requestSpace(array $data, array $identity): BookingRequest
    {
        return $this->withLockedSpace($data['bookable_space_id'], function (BookableSpace $space) use ($data, $identity): BookingRequest {
            $existing = BookingRequest::where($identity)->lockForUpdate()->first();
            if ($existing) {
                return $existing;
            }

            BookingWindow::checkSpace($space, $data['party_size']);
            if ($space->listing()->lockForUpdate()->first()?->price_on_request) {
                throw ValidationException::withMessages(['bookable_space_id' => 'Contact the resort for pricing and to reserve this cottage.']);
            }

            return BookingRequest::create($identity + $data + ['status' => BookingRequest::PENDING]);
        });
    }

    public function updateSpace(BookableSpace $space, string $name, ?int $capacity): void
    {
        $this->withLockedSpace($space->id, function (BookableSpace $current) use ($name, $capacity): void {
            if ($capacity !== null && ($current->capacity === null || $capacity < $current->capacity)) {
                $booking = $current->bookingRequests()->remainingConfirmed(now()->utc())
                    ->where('party_size', '>', $capacity)->lockForUpdate()->first(['id', 'party_size']);
                if ($booking) {
                    throw ValidationException::withMessages([
                        'capacity' => "Confirmed booking #{$booking->id} has {$booking->party_size} guests. Keep capacity at or above the party size of every confirmed booking with time remaining.",
                    ]);
                }
            }

            $current->update(['name' => $name, 'capacity' => $capacity]);
        });
    }

    public function setSpaceActive(BookableSpace $space, bool $active): void
    {
        $this->withLockedSpace($space->id, function (BookableSpace $current) use ($active): void {
            if ($active === $current->is_active) {
                return;
            }
            if (! $active) {
                $now = now()->utc();
                $booking = $current->bookingRequests()->remainingConfirmed($now)->lockForUpdate()->first(['id']);
                $block = $current->calendarBlocks()->remainingUnreleased($now)->lockForUpdate()->first(['id']);
                $conflicts = array_filter([
                    $booking ? "confirmed booking #{$booking->id}" : null,
                    $block ? "calendar block #{$block->id}" : null,
                ]);
                if ($conflicts) {
                    throw ValidationException::withMessages([
                        'space' => 'This space still has '.implode(' and ', $conflicts).'. Refresh the space page to review the remaining schedule before deactivating it.',
                    ]);
                }
            }

            $current->is_active = $active;
            $current->save();
        });
    }

    public function confirm(BookingRequest $booking, User $actor): void
    {
        $this->changeStatus($booking, $actor, BookingRequest::PENDING, BookingRequest::CONFIRMED);
    }

    public function decline(BookingRequest $booking, User $actor): void
    {
        $this->changeStatus($booking, $actor, BookingRequest::PENDING, BookingRequest::DECLINED);
    }

    public function cancel(BookingRequest $booking, User $actor): void
    {
        $this->changeStatus($booking, $actor, BookingRequest::CONFIRMED, BookingRequest::CANCELLED);
    }

    public function reschedule(BookingRequest $booking, User $actor, array $window): void
    {
        $this->withLockedBooking($booking, function (BookingRequest $current, BookableSpace $space) use ($actor, $window): void {
            $this->requireStatus($current, BookingRequest::CONFIRMED);
            $this->checkSlot($space, $window['starts_at'], $window['ends_at'], $current->party_size, $current->id);

            $previous = [
                'previous_starts_at' => $current->starts_at,
                'previous_ends_at' => $current->ends_at,
            ];
            $current->update([
                'starts_at' => $window['starts_at'],
                'ends_at' => $window['ends_at'],
            ]);
            $this->recordEvent($current, $actor, 'rescheduled', $previous);
        });
    }

    public function recordOffline(array $data, User $actor): BookingRequest
    {
        return $this->withLockedSpace($data['bookable_space_id'], function (BookableSpace $space) use ($data, $actor): BookingRequest {
            $this->checkSlot($space, $data['starts_at'], $data['ends_at'], $data['party_size']);

            $booking = BookingRequest::create($data + [
                'status' => BookingRequest::CONFIRMED,
                'idempotency_key' => (string) Str::uuid(),
            ]);
            $this->recordEvent($booking, $actor, 'offline_created');

            return $booking;
        });
    }

    public function blockTime(array $data, User $actor): CalendarBlock
    {
        return $this->withLockedSpace($data['bookable_space_id'], function (BookableSpace $space) use ($data, $actor): CalendarBlock {
            BookingWindow::checkOpenSpace($space);
            $this->checkSchedule($space, $data['starts_at'], $data['ends_at']);

            return $space->calendarBlocks()->create(Arr::except($data, ['bookable_space_id']) + [
                'created_by' => $actor->id,
                'created_at' => now()->utc(),
            ]);
        });
    }

    public function releaseBlock(CalendarBlock $block, User $actor): void
    {
        $this->withLockedSpace($block->bookable_space_id, function (BookableSpace $space) use ($block, $actor): void {
            $current = $space->calendarBlocks()->lockForUpdate()->findOrFail($block->id);

            if ($current->released_at === null) {
                $current->released_by = $actor->id;
                $current->released_at = now()->utc();
                $current->save();
            }
        });
    }

    private function changeStatus(BookingRequest $booking, User $actor, string $expected, string $next): void
    {
        $this->withLockedBooking($booking, function (BookingRequest $current, BookableSpace $space) use ($actor, $expected, $next): void {
            $this->requireStatus($current, $expected);

            if ($next === BookingRequest::CONFIRMED) {
                $this->checkSlot($space, $current->starts_at, $current->ends_at, $current->party_size, $current->id);
            }

            $current->update(['status' => $next]);
            $this->recordEvent($current, $actor, $next);

            if ($next === BookingRequest::CONFIRMED && $current->source === BookingRequest::SOURCE_WEBSITE && $current->guest) {
                Mail::to($current->guest->email)->queue(new BookingConfirmed(
                    $current->id,
                    $space->name,
                    $current->starts_at,
                    $current->ends_at,
                ));
            }
        });
    }

    private function withLockedBooking(BookingRequest $booking, Closure $change): void
    {
        $this->withLockedSpace($booking->bookable_space_id, function (BookableSpace $space) use ($booking, $change): void {
            $current = BookingRequest::query()->lockForUpdate()->findOrFail($booking->id);

            $change($current, $space);
        });
    }

    private function withLockedSpace(int $spaceId, Closure $change): mixed
    {
        return DB::transaction(function () use ($spaceId, $change): mixed {
            // Every schedule write must lock the space before reading reservations or blocks.
            $space = BookableSpace::query()->lockForUpdate()->find($spaceId);
            if (! $space) {
                throw ValidationException::withMessages(['bookable_space_id' => 'Choose an existing bookable space.']);
            }

            return $change($space);
        }, 3);
    }

    private function requireStatus(BookingRequest $booking, string $status): void
    {
        if ($booking->status !== $status) {
            throw ValidationException::withMessages(['booking' => 'This action requires a '.ucfirst($status).' booking. Refresh to see the latest status.']);
        }
    }

    private function checkSlot(BookableSpace $space, CarbonInterface $start, CarbonInterface $end, int $partySize, ?int $except = null): void
    {
        BookingWindow::checkSpace($space, $partySize);
        $this->checkSchedule($space, $start, $end, $except);
    }

    private function checkSchedule(BookableSpace $space, CarbonInterface $start, CarbonInterface $end, ?int $except = null): void
    {
        if ($start->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages(['starts_at' => 'The requested start time has passed.']);
        }

        $overlaps = $space->bookingRequests()->confirmedOverlapping($start, $end);
        if ($except !== null) {
            $overlaps->whereKeyNot($except);
        }

        // A locking read sees committed bookings even under MariaDB's repeatable-read isolation.
        if ($overlaps->lockForUpdate()->first(['id'])) {
            throw ValidationException::withMessages(['booking' => 'This space already has a confirmed reservation that overlaps the requested time. No changes were saved.']);
        }
        if ($space->calendarBlocks()->activeOverlapping($start, $end)->lockForUpdate()->first(['id'])) {
            throw ValidationException::withMessages(['booking' => 'This space has an active calendar block that overlaps the requested time. No changes were saved.']);
        }
    }

    private function recordEvent(BookingRequest $booking, User $actor, string $action, array $previous = []): void
    {
        $booking->events()->create($previous + [
            'actor_id' => $actor->id,
            'action' => $action,
            'occurred_at' => now()->utc(),
            'starts_at' => $booking->starts_at,
            'ends_at' => $booking->ends_at,
        ]);
    }
}

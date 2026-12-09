<?php

namespace App\Http\Controllers;

use App\Models\BookableSpace;
use App\Models\BookingRequest;
use App\Support\BookingWindow;
use App\Support\ReservationWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingRequestController extends Controller
{
    public function availability(Request $request): View
    {
        $spaces = BookableSpace::query()->where('is_active', true)
            ->whereDoesntHave('listing', fn ($listing) => $listing->where('price_on_request', true))
            ->orderBy('name');
        $eventVenuesOnly = $request->query('type') === 'event venue';
        if ($eventVenuesOnly) {
            $spaces->where('type', 'event venue');
        }
        $checked = $request->hasAny(['starts_at', 'ends_at']);
        $window = null;

        if ($checked) {
            try {
                $window = BookingWindow::validate($request);
            } catch (ValidationException $exception) {
                throw $exception->redirectTo(route('availability', $eventVenuesOnly ? ['type' => 'event venue'] : []));
            }
            $spaces->withExists(['bookingRequests as has_confirmed_reservation' => fn ($bookings) => $bookings
                ->confirmedOverlapping($window['starts_at'], $window['ends_at'])]);
        }

        $spaces = $spaces->with(['calendarBlocks' => function ($blocks) use ($window): void {
            $blocks->select(['id', 'bookable_space_id', 'starts_at', 'ends_at'])->orderBy('starts_at');

            if ($window) {
                $blocks->activeOverlapping($window['starts_at'], $window['ends_at']);
            } else {
                $blocks->unreleased()->where('ends_at', '>', now()->utc());
            }
        }])->get();

        $blockedSpaces = $spaces->filter(fn (BookableSpace $space) => $space->calendarBlocks->isNotEmpty());

        return view('bookings.availability', [
            'spaces' => $checked ? $spaces->reject(fn (BookableSpace $space) => $space->has_confirmed_reservation || $space->calendarBlocks->isNotEmpty()) : $spaces,
            'hasActiveSpaces' => $spaces->isNotEmpty(),
            'blockedSpaces' => $blockedSpaces,
            'checked' => $checked,
            'eventVenuesOnly' => $eventVenuesOnly,
            'idempotencyKey' => (string) Str::uuid(),
        ]);
    }

    public function index(Request $request): View
    {
        $bookings = BookingRequest::where('guest_id', $request->user()->id)
            ->with('space')->latest('id')->simplePaginate(15);

        return view('bookings.mine', compact('bookings'));
    }

    public function show(Request $request, string $booking): View
    {
        $booking = BookingRequest::where('guest_id', $request->user()->id)
            ->with('space')->findOrFail($booking);

        return view('bookings.show', compact('booking'));
    }

    public function store(Request $request, ReservationWorkflow $workflow): RedirectResponse
    {
        $key = $request->validate(['idempotency_key' => ['required', 'uuid']]);
        $identity = [
            'guest_id' => $request->user()->id,
            'idempotency_key' => strtolower($key['idempotency_key']),
        ];

        // A retry returns its original booking even if the requested time has since passed.
        $booking = BookingRequest::where($identity)->first();
        if ($booking) {
            return to_route('my-bookings.show', $booking);
        }

        $data = BookingWindow::validate($request, BookingWindow::SPACE_RULES);
        $booking = $workflow->requestSpace($data, $identity);

        return to_route('my-bookings.show', $booking);
    }
}

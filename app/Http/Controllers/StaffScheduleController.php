<?php

namespace App\Http\Controllers;

use App\Models\BookableSpace;
use App\Support\BookingWindow;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StaffScheduleController extends Controller
{
    public function index(Request $request): View|RedirectResponse
    {
        $zone = BookingWindow::TIMEZONE;
        $today = CarbonImmutable::today($zone);
        $todayUrl = route('staff.schedule', ['date' => $today->toDateString()]);

        try {
            $date = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']])['date'] ?? null;
        } catch (ValidationException $exception) {
            throw $exception->redirectTo($todayUrl);
        }

        if ($date === null) {
            return redirect()->to($todayUrl);
        }

        $day = CarbonImmutable::parse($date, $zone)->startOfDay();
        $start = $day->utc();
        $end = $day->addDay()->utc();
        $spaces = BookableSpace::query()->orderBy('name')->with([
            'bookingRequests' => fn ($bookings) => $bookings->confirmedOverlapping($start, $end),
            'calendarBlocks' => fn ($blocks) => $blocks->activeOverlapping($start, $end),
        ])->get();

        $schedules = $spaces->map(fn (BookableSpace $space) => [
            'space' => $space,
            'entries' => $space->bookingRequests->toBase()->concat($space->calendarBlocks)->sortBy('starts_at'),
        ])->filter(fn (array $schedule) => $schedule['space']->is_active || $schedule['entries']->isNotEmpty());

        return view('staff.schedule', compact('day', 'todayUrl', 'zone', 'schedules'));
    }
}

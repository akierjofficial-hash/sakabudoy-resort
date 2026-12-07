<?php

namespace App\Http\Controllers;

use App\Models\BookingRequest;
use App\Models\CalendarBlock;
use App\Support\BookingWindow;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class StaffDashboardController extends Controller
{
    public function index(): View
    {
        $now = CarbonImmutable::now(BookingWindow::TIMEZONE);
        $today = $now->startOfDay();
        $reservations = BookingRequest::confirmedOverlapping($today->utc(), $today->addDay()->utc());
        $pending = BookingRequest::where('status', BookingRequest::PENDING);
        $activeBlocks = CalendarBlock::unreleased()
            ->where('starts_at', '<=', $now->utc())
            ->where('ends_at', '>', $now->utc());

        return view('staff.overview', [
            'today' => $today,
            'confirmedCount' => (clone $reservations)->count(),
            'pendingCount' => (clone $pending)->count(),
            'blockCount' => $activeBlocks->count(),
            'reservations' => $reservations->with(['space', 'guest'])->orderBy('starts_at')->orderBy('id')->limit(6)->get(),
            'pending' => $pending->with(['space', 'guest'])->oldest()->orderBy('id')->limit(6)->get(),
        ]);
    }
}

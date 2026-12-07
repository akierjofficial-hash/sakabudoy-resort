<?php

namespace App\Http\Controllers;

use App\Models\BookableSpace;
use App\Models\BookingRequest;
use App\Models\User;
use App\Support\BookingWindow;
use App\Support\ReservationWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingStaffController extends Controller
{
    public function __construct(private readonly ReservationWorkflow $workflow) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', BookingRequest::PENDING);
        abort_unless(in_array($status, BookingRequest::STATUSES, true), 404);

        try {
            $filters = $request->validate([
                'q' => ['nullable', 'string', 'max:120'],
                'space' => ['nullable', 'integer', 'min:1'],
                'date' => ['nullable', 'date_format:Y-m-d'],
            ]);
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('staff.bookings.index', ['status' => $status]));
        }
        $query = BookingRequest::query();
        if (($search = $filters['q'] ?? '') !== '') {
            $number = ltrim($search, '#');
            if (ctype_digit($number)) {
                $query->whereKey($number);
            } else {
                $pattern = '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                $query->where(fn ($bookings) => $bookings
                    ->whereRaw("offline_guest_name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereHas('guest', fn ($guests) => $guests->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])));
            }
        }
        if ($space = $filters['space'] ?? null) {
            $query->where('bookable_space_id', $space);
        }
        if ($date = $filters['date'] ?? null) {
            $day = CarbonImmutable::parse($date, BookingWindow::TIMEZONE)->startOfDay();
            BookingWindow::overlapping($query, $day->utc(), $day->addDay()->utc());
        }

        $totals = (clone $query)->select('status')->selectRaw('COUNT(*) AS total')
            ->groupBy('status')->pluck('total', 'status');
        $statusCounts = [];
        foreach (BookingRequest::STATUSES as $bookingStatus) {
            $statusCounts[$bookingStatus] = (int) $totals->get($bookingStatus, 0);
        }

        $query->where('status', $status)->with(['space', 'guest']);
        $bookings = ($status === BookingRequest::PENDING ? $query->oldest() : $query->orderBy('starts_at'))
            ->orderBy('id')->simplePaginate(15)->appends(['status' => $status] + $filters);

        return view('bookings.staff', [
            'bookings' => $bookings, 'status' => $status, 'filters' => $filters,
            'spaces' => BookableSpace::orderBy('name')->get(),
            'statusCounts' => $statusCounts,
        ]);
    }

    public function show(BookingRequest $booking): View
    {
        $booking->load(['space', 'guest', 'events' => fn ($events) => $events->latest('id')->with('actor')]);

        return view('bookings.staff-detail', compact('booking'));
    }

    public function createOffline(): View
    {
        $spaces = BookableSpace::where('is_active', true)->orderBy('name')->get();

        return view('bookings.staff-offline', compact('spaces'));
    }

    public function storeOffline(Request $request): RedirectResponse
    {
        $data = BookingWindow::validate($request, BookingWindow::SPACE_RULES + [
            'offline_guest_name' => ['required', 'string', 'max:255'],
            'offline_guest_contact' => ['required', 'string', 'max:255'],
            'source' => ['required', Rule::in(array_keys(BookingRequest::OFFLINE_SOURCES))],
        ]);
        $booking = $this->workflow->recordOffline($data, $request->user());

        return to_route('staff.bookings.show', $booking)->with('status', 'Offline reservation confirmed.');
    }

    public function confirm(Request $request, BookingRequest $booking): RedirectResponse
    {
        $this->workflow->confirm($booking, $request->user());

        return to_route('staff.bookings.show', $booking)->with('status', 'Reservation confirmed.');
    }

    public function decline(Request $request, BookingRequest $booking): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);
        $this->workflow->decline($booking, $request->user());

        return to_route('staff.bookings.show', $booking)->with('status', 'Request declined.');
    }

    public function cancel(Request $request, BookingRequest $booking): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']]);
        $this->workflow->cancel($booking, $request->user());

        return to_route('staff.bookings.show', $booking)->with('status', 'Reservation cancelled. Its time window was released.');
    }

    public function reschedule(Request $request, BookingRequest $booking): RedirectResponse
    {
        $window = BookingWindow::validate($request, [
            'bookable_space_id' => ['missing'],
        ]);
        $this->workflow->reschedule($booking, $request->user(), $window);

        return to_route('staff.bookings.show', $booking)->with('status', 'Reservation rescheduled.');
    }

    public function confirmAction(BookingRequest $booking, string $action): View
    {
        abort_unless(in_array($action, ['decline', 'cancel'], true), 404);

        return view('staff.confirm-action', compact('booking', 'action'));
    }

    public function staffAccess(): View
    {
        $managers = User::where('role', User::MANAGER)->orderBy('name')->orderBy('id')->get(['id', 'name', 'email']);

        $canCreatePasswordManager = config('app.env') === 'local' || config('resort.staff_password_login');
        $googleReady = GoogleSignInController::googleConfigured();

        return view('staff.access', compact('managers', 'canCreatePasswordManager', 'googleReady'));
    }

    public function grantManager(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $updated = User::where('email', Str::lower($data['email']))
            ->whereNotNull('google_id')->whereNotNull('email_verified_at')
            ->where('role', User::GUEST)->update(['role' => User::MANAGER]);

        if (! $updated) {
            throw ValidationException::withMessages(['email' => 'Enter the verified Google email of an existing Guest account.']);
        }

        return to_route('staff.access')->with('status', 'Manager access granted.');
    }

    public function revokeManager(User $manager): RedirectResponse
    {
        $updated = User::whereKey($manager->id)->where('role', User::MANAGER)->update(['role' => User::GUEST]);
        if (! $updated) {
            throw ValidationException::withMessages(['manager' => 'This account no longer has Manager access.']);
        }

        return to_route('staff.access')->with('status', 'Manager access revoked.');
    }

    public function createLocalManager(Request $request): RedirectResponse
    {
        abort_unless(config('app.env') === 'local' || config('resort.staff_password_login'), 404);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:12', 'regex:/\A.{1,72}\z/s', 'confirmed'],
        ], ['password.regex' => 'Use a password up to 72 bytes long.']);

        try {
            User::forceCreate([
                'name' => $data['name'],
                'email' => Str::lower($data['email']),
                'password' => $data['password'],
                'role' => User::MANAGER,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'An account already uses that email address.']);
        }

        return to_route('staff.access')->with('status', 'Manager account created.');
    }
}

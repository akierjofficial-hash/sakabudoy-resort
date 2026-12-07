<?php

namespace App\Http\Controllers;

use App\Models\BookableSpace;
use App\Models\ListingRate;
use App\Support\ReservationWorkflow;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookableSpaceController extends Controller
{
    public function index(): View
    {
        $spaces = BookableSpace::orderByDesc('is_active')->orderBy('name')->simplePaginate(20);

        $listings = ListingRate::where('status', 'published')
            ->whereNotIn('key', BookableSpace::select('listing_key')->whereNotNull('listing_key'))
            ->whereNotIn('name', BookableSpace::select('name')->whereNull('listing_key'))
            ->orderBy('name')
            ->get(['key', 'name', 'category', 'capacity']);

        return view('staff.spaces', compact('spaces', 'listings'));
    }

    public function store(Request $request): RedirectResponse
    {
        if ($request->has('listing_key')) {
            $request->validate(['listing_key' => ['required', 'string', 'max:40']]);
            $listing = ListingRate::where('status', 'published')->find($request->input('listing_key'));
            if (!$listing) {
                throw ValidationException::withMessages(['listing_key' => 'Choose a published listing.']);
            }
            if ($listing->capacity === null && $listing->category !== 'cottage') {
                throw ValidationException::withMessages(['listing_key' => 'Set the maximum guest capacity in Listings & Rates first.']);
            }
            $request->merge([
                'capacity' => $listing->capacity,
                'name' => $request->filled('name') ? $request->input('name') : $listing->name,
                'type' => $listing->category === 'event' ? 'event venue' : $listing->category,
            ]);
        }
        $data = $request->validate(BookableSpace::detailRules($request->input('type') === 'cottage' ? 'cottage' : null) + [
            'type' => ['required', Rule::in(BookableSpace::TYPES)],
            'listing_key' => ['sometimes', 'string'],
        ]);

        try {
            $space = BookableSpace::create($data);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'A space with this name already exists.']);
        }

        return to_route('staff.spaces.edit', $space)->with('status', 'Space added.');
    }

    public function edit(BookableSpace $space): View
    {
        $now = now()->utc();
        $reservations = $space->bookingRequests()->remainingConfirmed($now)->orderBy('starts_at')->orderBy('id')->get();
        $blocks = $space->calendarBlocks()->remainingUnreleased($now)->orderBy('starts_at')->orderBy('id')->get();

        return view('staff.space-edit', compact('space', 'reservations', 'blocks'));
    }

    public function update(Request $request, BookableSpace $space, ReservationWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate(BookableSpace::detailRules($space->type));

        try {
            $workflow->updateSpace($space, $data['name'], $data['capacity'] ?? null);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'A space with this name already exists.']);
        }

        return to_route('staff.spaces.edit', $space)->with('status', 'Space updated.');
    }

    public function deactivate(BookableSpace $space, ReservationWorkflow $workflow): RedirectResponse
    {
        $workflow->setSpaceActive($space, false);

        return to_route('staff.spaces.edit', $space)->with('status', 'Space deactivated.');
    }

    public function reactivate(BookableSpace $space, ReservationWorkflow $workflow): RedirectResponse
    {
        $workflow->setSpaceActive($space, true);

        return to_route('staff.spaces.edit', $space)->with('status', 'Space reactivated.');
    }
}

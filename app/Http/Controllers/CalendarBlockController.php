<?php

namespace App\Http\Controllers;

use App\Models\BookableSpace;
use App\Models\CalendarBlock;
use App\Support\BookingWindow;
use App\Support\ReservationWorkflow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CalendarBlockController extends Controller
{
    public function __construct(private readonly ReservationWorkflow $workflow) {}

    public function index(Request $request): View
    {
        $history = $request->query('view') === 'history';
        $inEffect = $request->query('view') === 'now';
        $now = now()->utc();
        $blocks = CalendarBlock::with(['space', 'creator', 'releaser']);

        $selectedBlock = null;
        if ($request->has('block')) {
            $selectedBlock = CalendarBlock::findOrFail($request->integer('block'));
            $blocks->whereKey($selectedBlock->id);
            $history = $selectedBlock->released_at !== null || $selectedBlock->ends_at->lessThanOrEqualTo($now);
            $inEffect = false;
        } elseif ($history) {
            $blocks->where(fn ($query) => $query->whereNotNull('released_at')->orWhere('ends_at', '<=', $now))
                ->latest('id');
        } else {
            $blocks->unreleased()->where('ends_at', '>', $now)->orderBy('starts_at')->orderBy('id');
            if ($inEffect) {
                $blocks->where('starts_at', '<=', $now);
            }
        }

        return view('bookings.calendar-blocks', [
            'blocks' => $blocks->simplePaginate(15)->withQueryString(),
            'history' => $history,
            'inEffect' => $inEffect,
            'selectedBlock' => $selectedBlock,
            'spaces' => BookableSpace::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = BookingWindow::validate($request, [
            'bookable_space_id' => BookingWindow::SPACE_ID_RULES,
            'reason' => ['required', Rule::in(array_keys(CalendarBlock::REASONS))],
            'staff_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->workflow->blockTime($data, $request->user());

        return to_route('staff.blocks.index')->with('status', 'Time blocked.');
    }

    public function release(Request $request, CalendarBlock $block): RedirectResponse
    {
        $this->workflow->releaseBlock($block, $request->user());

        return to_route('staff.blocks.index')->with('status', 'Calendar block released.');
    }
}

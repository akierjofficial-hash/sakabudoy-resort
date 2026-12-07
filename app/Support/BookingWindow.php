<?php

namespace App\Support;

use App\Models\BookableSpace;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class BookingWindow
{
    public const TIMEZONE = 'Asia/Manila';

    public const SPACE_ID_RULES = ['required', 'integer', 'min:1'];

    public const SPACE_RULES = [
        'bookable_space_id' => self::SPACE_ID_RULES,
        'party_size' => ['required', 'integer', 'min:1'],
    ];

    public static function checkSpace(?BookableSpace $space, int $partySize): void
    {
        self::checkOpenSpace($space);

        if ($space->capacity !== null && $partySize > $space->capacity) {
            throw ValidationException::withMessages(['party_size' => "This space can accommodate up to {$space->capacity} people."]);
        }
    }

    public static function checkOpenSpace(?BookableSpace $space): void
    {
        if (! $space?->is_active) {
            throw ValidationException::withMessages(['bookable_space_id' => 'Choose a space currently open for bookings.']);
        }
    }

    public static function overlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return $query->where('starts_at', '<', $end)->where('ends_at', '>', $start);
    }

    /**
     * Validate the resort-local form times and return them as UTC timestamps.
     */
    public static function validate(Request $request, array $rules = []): array
    {
        $format = 'Y-m-d\TH:i';
        $validator = Validator::make($request->all(), [
            'starts_at' => ['required', 'date_format:'.$format],
            'ends_at' => ['required', 'date_format:'.$format],
        ] + $rules);

        $validator->after(function ($validator) use ($request, $format): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $start = CarbonImmutable::createFromFormat('!'.$format, $request->input('starts_at'), self::TIMEZONE);
            $end = CarbonImmutable::createFromFormat('!'.$format, $request->input('ends_at'), self::TIMEZONE);

            if ($start->lessThanOrEqualTo(now())) {
                $validator->errors()->add('starts_at', 'Choose a start time in the future (Philippine time).');
            }

            if ($end->lessThanOrEqualTo($start)) {
                $validator->errors()->add('ends_at', 'Choose an end time after the start time.');
            }
        });

        $data = $validator->validate();
        foreach (['starts_at', 'ends_at'] as $field) {
            $data[$field] = CarbonImmutable::createFromFormat('!'.$format, $data[$field], self::TIMEZONE)->utc();
        }

        return $data;
    }
}

<?php

namespace App\Models;

use App\Support\BookingWindow;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarBlock extends Model
{
    public const REASONS = ['maintenance' => 'Maintenance', 'private_use' => 'Private Use'];

    public $timestamps = false;

    protected $fillable = ['starts_at', 'ends_at', 'reason', 'staff_note', 'created_by', 'created_at'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'released_at' => 'immutable_datetime',
        ];
    }

    public function space(): BelongsTo
    {
        return $this->belongsTo(BookableSpace::class, 'bookable_space_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function releaser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by');
    }

    public function scopeUnreleased(Builder $query): Builder
    {
        return $query->whereNull('released_at');
    }

    public function scopeActiveOverlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return BookingWindow::overlapping($query->unreleased(), $start, $end);
    }

    public function scopeRemainingUnreleased(Builder $query, CarbonInterface $asOf): Builder
    {
        return $query->unreleased()->where('ends_at', '>', $asOf);
    }
}

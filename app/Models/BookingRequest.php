<?php

namespace App\Models;

use App\Support\BookingWindow;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookingRequest extends Model
{
    public const PENDING = 'pending';

    public const CONFIRMED = 'confirmed';

    public const DECLINED = 'declined';

    public const CANCELLED = 'cancelled';

    public const STATUSES = [self::PENDING, self::CONFIRMED, self::DECLINED, self::CANCELLED];

    public const SOURCE_WEBSITE = 'website';

    public const OFFLINE_SOURCES = ['messenger' => 'Messenger', 'phone' => 'Phone', 'walk-in' => 'Walk-in'];

    protected $fillable = [
        'guest_id', 'bookable_space_id', 'starts_at', 'ends_at',
        'party_size', 'status', 'idempotency_key',
        'source', 'offline_guest_name', 'offline_guest_contact',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime'];
    }

    public function space(): BelongsTo
    {
        return $this->belongsTo(BookableSpace::class, 'bookable_space_id');
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guest_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(BookingEvent::class);
    }

    public function scopeConfirmedOverlapping(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return BookingWindow::overlapping($query->where('status', self::CONFIRMED), $start, $end);
    }

    public function scopeRemainingConfirmed(Builder $query, CarbonInterface $asOf): Builder
    {
        return $query->where('status', self::CONFIRMED)->where('ends_at', '>', $asOf);
    }
}

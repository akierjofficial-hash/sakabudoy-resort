<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookableSpace extends Model
{
    public const TYPES = ['room', 'cottage', 'event venue'];

    public static function detailRules(?string $type): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'capacity' => [$type === 'cottage' ? 'nullable' : 'required', 'integer', 'between:1,2147483647'],
        ];
    }

    public function capacityLabel(): string
    {
        return $this->capacity === null ? 'No fixed guest limit' : 'Up to '.$this->capacity.' '.\Illuminate\Support\Str::plural('guest', $this->capacity);
    }

    protected $fillable = ['name', 'type', 'capacity', 'listing_key'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function bookingRequests(): HasMany
    {
        return $this->hasMany(BookingRequest::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(ListingRate::class, 'listing_key');
    }

    public function calendarBlocks(): HasMany
    {
        return $this->hasMany(CalendarBlock::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ListingRate extends Model
{
    public const CATEGORIES = ['room' => 'Rooms', 'cottage' => 'Cottages and tables', 'event' => 'Event spaces and rates'];

    public const STATUSES = ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'];

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['name', 'category', 'capacity', 'capacity_from', 'description', 'rate_unit', 'status', 'photos',
        'regular_rate', 'price_on_request', 'published', 'promo_rate', 'promo_starts_on', 'promo_ends_on'];

    protected $casts = ['published' => 'boolean', 'price_on_request' => 'boolean', 'regular_rate' => 'decimal:2', 'promo_rate' => 'decimal:2', 'photos' => 'array'];

    public function photoVersion(): string
    {
        return hash('sha256', json_encode($this->photos ?? [], JSON_THROW_ON_ERROR));
    }

    public function capacityDisplay(): ?string
    {
        if ($this->capacity === null) {
            return null;
        }

        return $this->capacity_from === null ? (string) $this->capacity : "{$this->capacity_from}–{$this->capacity}";
    }

    public function promoActive(string $date): bool
    {
        return $this->published && $this->promo_rate !== null
            && $this->promo_starts_on <= $date && $date <= $this->promo_ends_on;
    }
}

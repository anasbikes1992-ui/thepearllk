<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmeOperatingHour extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'sme_listing_id',
        'day_of_week',
        'opens_at',
        'closes_at',
        'is_closed',
    ];

    protected $casts = [
        'is_closed' => 'boolean',
    ];

    public function smeListing(): BelongsTo
    {
        return $this->belongsTo(SmeListing::class, 'sme_listing_id');
    }

    // Business methods
    public function isOpenNow(): bool
    {
        if ($this->is_closed) {
            return false;
        }

        $currentTime = now()->format('H:i:s');
        $currentDay = now()->format('l');

        return $this->day_of_week === $currentDay 
            && $currentTime >= $this->opens_at 
            && $currentTime <= $this->closes_at;
    }
}

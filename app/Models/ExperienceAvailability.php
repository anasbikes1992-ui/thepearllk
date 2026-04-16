<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExperienceAvailability extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'experience_listing_id',
        'date',
        'start_time',
        'available_spots',
        'booked_spots',
        'is_available',
    ];

    protected $casts = [
        'date' => 'date',
        'available_spots' => 'integer',
        'booked_spots' => 'integer',
        'is_available' => 'boolean',
    ];

    public function experience(): BelongsTo
    {
        return $this->belongsTo(ExperienceListing::class, 'experience_listing_id');
    }

    // Scopes
    public function scopeAvailable($query)
    {
        return $query->where('is_available', true)
            ->where('available_spots', '>', 0)
            ->where('date', '>=', now()->toDateString());
    }

    // Business methods
    public function reserveSpots(int $spots): bool
    {
        if ($this->available_spots < $spots) {
            return false;
        }

        $this->available_spots -= $spots;
        $this->booked_spots += $spots;

        if ($this->available_spots <= 0) {
            $this->is_available = false;
        }

        $this->save();
        return true;
    }

    public function releaseSpots(int $spots): void
    {
        $this->available_spots += $spots;
        $this->booked_spots = max(0, $this->booked_spots - $spots);
        $this->is_available = true;
        $this->save();
    }
}

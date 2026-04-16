<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExperienceBooking extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'booking_number',
        'experience_listing_id',
        'customer_id',
        'experience_provider_id',
        'booking_date',
        'start_time',
        'participants',
        'price_per_person',
        'base_price',
        'platform_fee',
        'provider_earnings',
        'total_price',
        'participant_details',
        'special_requests',
        'payment_status',
        'payment_id',
        'status',
        'confirmed_at',
        'completed_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected $casts = [
        'booking_date' => 'date',
        'participants' => 'integer',
        'price_per_person' => 'decimal:2',
        'base_price' => 'decimal:2',
        'platform_fee' => 'decimal:2',
        'provider_earnings' => 'decimal:2',
        'total_price' => 'decimal:2',
        'participant_details' => 'array',
        'confirmed_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function experience(): BelongsTo
    {
        return $this->belongsTo(ExperienceListing::class, 'experience_listing_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(ExperienceProvider::class, 'experience_provider_id');
    }

    public function payment(): MorphOne
    {
        return $this->morphOne(Payment::class, 'payable');
    }

    public function reviews(): MorphMany
    {
        return $this->morphMany(Review::class, 'booking');
    }

    // Scopes
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('status', 'confirmed')
            ->where('booking_date', '>=', now()->toDateString());
    }

    public function scopePast($query)
    {
        return $query->where('status', 'completed')
            ->where('booking_date', '<', now()->toDateString());
    }

    // Lifecycle methods
    public function confirm(): void
    {
        $this->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
    }

    public function complete(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        // Increment provider's completed bookings
        $this->provider->increment('completed_bookings');
    }

    public function cancel(string $reason = null): void
    {
        $this->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ]);

        // Release availability spots
        $availability = ExperienceAvailability::where('experience_listing_id', $this->experience_listing_id)
            ->where('date', $this->booking_date)
            ->where('start_time', $this->start_time)
            ->first();

        if ($availability) {
            $availability->releaseSpots($this->participants);
        }
    }
}
